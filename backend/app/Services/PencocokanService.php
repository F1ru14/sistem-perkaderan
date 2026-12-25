<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Exceptions\StateConflictException;
use App\Models\FacilitatorProfile;
use App\Models\KaderMinat;
use App\Models\Minat;
use App\Models\Pendampingan;
use App\Models\PendampinganRiwayat;
use App\Models\SiklusMinat;
use App\Models\TesMinatHasil;
use App\Models\User;
use App\Support\Waktu;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PencocokanService
{
    public const PESAN_KONFLIK = 'Data sudah berubah. Muat ulang halaman lalu coba lagi.';

    public function __construct(
        private NotifikasiService $notifikasi,
        private AuditService $audit,
        private AnalitikService $analitik,
    ) {}

    /**
     * Serializes every operation that changes or relies on rumpun coverage.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function denganKunciCakupan(callable $callback)
    {
        $kunci = 'sistem_perkaderan_cakupan_rumpun';
        $hasil = DB::selectOne('SELECT GET_LOCK(?, 10) AS dikunci', [$kunci]);
        if (! $hasil || (int) $hasil->dikunci !== 1) {
            throw new StateConflictException('Data sedang diperbarui. Coba lagi.');
        }

        try {
            return $callback();
        } finally {
            DB::selectOne('SELECT RELEASE_LOCK(?) AS dilepas', [$kunci]);
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function transaksiDenganKunci(callable $callback)
    {
        return $this->denganKunciCakupan(fn () => DB::transaction($callback));
    }

    public function bebanAktif(string $fasilitatorId): int
    {
        return Pendampingan::where('fasilitator_id', $fasilitatorId)->where('status', 'aktif')->count();
    }

    /** @return array<int, string> */
    public function rumpunKader(string $kaderId): array
    {
        return KaderMinat::where('kader_id', $kaderId)
            ->with('minat')
            ->get()
            ->map(fn (KaderMinat $km) => $km->minat?->rumpun)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $tambahan
     * @return array<int, string>
     */
    public function rumpunBelumTercakup(?string $kecualiUserId = null, array $tambahan = []): array
    {
        $tercakup = User::query()
            ->where('role', 'fasilitator')
            ->where('status', 'aktif')
            ->when($kecualiUserId, fn ($q) => $q->where('id', '!=', $kecualiUserId))
            ->with('facilitatorProfile')
            ->get()
            ->flatMap(fn (User $u) => $u->facilitatorProfile?->rumpun ?? [])
            ->merge($tambahan)
            ->unique()
            ->all();

        return array_values(array_diff(array_keys(Minat::RUMPUN), $tercakup));
    }

    /** @return array<int, string> */
    public function rumpunMentor(User $mentor): array
    {
        return $mentor->minatMentor
            ->map(fn (Minat $m) => $m->rumpun)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function adaMentorAktifDenganMinat(string $minatId): bool
    {
        return User::query()
            ->where('role', 'mentor')
            ->where('status', 'aktif')
            ->whereHas('minatMentor', fn ($q) => $q->where('minat.id', $minatId))
            ->exists();
    }

    public function adaMentorAktifUntukRumpun(string $rumpun, ?string $kecualiUserId = null, ?string $kecualiMinatId = null): bool
    {
        return User::query()
            ->where('role', 'mentor')
            ->where('status', 'aktif')
            ->when($kecualiUserId, fn ($q) => $q->where('id', '!=', $kecualiUserId))
            ->whereHas('minatMentor', function ($q) use ($rumpun, $kecualiMinatId) {
                $q->where('rumpun', $rumpun);
                if ($kecualiMinatId) {
                    $q->where('minat.id', '!=', $kecualiMinatId);
                }
            })
            ->exists();
    }

    /** @param array<int, string> $rumpun */
    public function memenuhiSyarat(User $fasilitator, ?string $kecualiPendampinganId = null, array $rumpun = []): bool
    {
        if ($fasilitator->role !== 'fasilitator' || ! $fasilitator->isActive()) {
            return false;
        }
        $profil = $fasilitator->facilitatorProfile;
        if (! $profil) {
            return false;
        }
        if ($rumpun !== [] && array_diff($rumpun, $profil->rumpun ?? []) !== []) {
            return false;
        }
        $beban = Pendampingan::where('fasilitator_id', $fasilitator->id)
            ->where('status', 'aktif')
            ->when($kecualiPendampinganId, fn ($q) => $q->where('id', '!=', $kecualiPendampinganId))
            ->count();

        return $beban < $profil->kapasitas;
    }

    /**
     * @param  array<int, string>  $rumpun
     * @return Collection<int, User>
     */
    public function kandidatMemenuhiSyarat(?string $kecualiPendampinganId = null, bool $kunci = false, array $rumpun = []): Collection
    {
        $query = User::query()
            ->where('role', 'fasilitator')
            ->where('status', 'aktif')
            ->whereHas('facilitatorProfile')
            ->with('facilitatorProfile');

        $kandidat = $query->get();
        if ($kunci) {
            FacilitatorProfile::whereIn('user_id', $kandidat->pluck('id'))->lockForUpdate()->get();
            $kandidat = User::query()
                ->where('role', 'fasilitator')
                ->where('status', 'aktif')
                ->whereHas('facilitatorProfile')
                ->with('facilitatorProfile')
                ->get();
        }

        return $kandidat
            ->filter(fn (User $u) => $this->memenuhiSyarat($u, $kecualiPendampinganId, $rumpun))
            ->sortBy(fn (User $u) => sprintf('%06d-%s', $this->bebanAktif($u->id), $u->id))
            ->values();
    }

    /**
     * @param  array{minat?: array{minat_id: string, motivasi: string, tujuan_awal: array<int, string>}|null, fasilitator_id?: ?string}  $data
     */
    public function ajukanPermintaan(User $kader, array $data): Pendampingan
    {
        return $this->transaksiDenganKunci(function () use ($kader, $data) {
            User::whereKey($kader->id)->lockForUpdate()->first();

            $terbuka = Pendampingan::where('kader_id', $kader->id)
                ->whereIn('status', Pendampingan::STATUS_OPEN)
                ->lockForUpdate()
                ->first();
            if ($terbuka) {
                throw new StateConflictException('Kamu masih memiliki permintaan atau pendampingan yang berjalan.');
            }

            $kaderMinat = KaderMinat::where('kader_id', $kader->id)->lockForUpdate()->get();
            if ($kaderMinat->isEmpty()) {
                if (! TesMinatHasil::where('kader_id', $kader->id)->exists()) {
                    throw new ApiException(409, 'BELUM_TES_MINAT', 'Selesaikan Tes Minat terlebih dahulu.');
                }
                $item = $data['minat'] ?? null;
                if (! is_array($item) || empty($item['minat_id'])) {
                    throw ValidationException::withMessages(['minat' => 'Pilih tepat 1 minat aktif.']);
                }
                if (! Minat::whereKey($item['minat_id'])->where('status', 'aktif')->exists()) {
                    throw ValidationException::withMessages(['minat' => 'Pilih tepat 1 minat aktif.']);
                }
                $kaderMinat->push(KaderMinat::create([
                    'kader_id' => $kader->id,
                    'minat_id' => $item['minat_id'],
                    'motivasi' => $item['motivasi'],
                    'tujuan_awal' => array_values($item['tujuan_awal']),
                ]));
            }

            $wajibRumpun = $this->rumpunKader($kader->id);
            $fasilitator = null;
            $pilihan = $data['fasilitator_id'] ?? null;
            if ($pilihan) {
                $profil = FacilitatorProfile::where('user_id', $pilihan)->lockForUpdate()->first();
                $calon = $profil ? User::with('facilitatorProfile')->find($pilihan) : null;
                if (! $calon || ! $profil || ! $this->memenuhiSyarat($calon, null, $wajibRumpun)) {
                    throw ValidationException::withMessages([
                        'fasilitator_id' => 'Fasilitator yang dipilih sudah tidak tersedia atau tidak mencakup rumpun minatmu. Pilih Fasilitator lain atau gunakan rekomendasi sistem.',
                    ]);
                }
                $fasilitator = $calon;
            } else {
                $fasilitator = $this->kandidatMemenuhiSyarat(null, true, $wajibRumpun)->first();
            }

            $status = $fasilitator ? 'menunggu' : 'belum_terhubung';
            $pendampingan = Pendampingan::create([
                'kader_id' => $kader->id,
                'fasilitator_id' => $fasilitator?->id,
                'status' => $status,
            ]);

            PendampinganRiwayat::create([
                'pendampingan_id' => $pendampingan->id,
                'jenis' => 'status',
                'status_asal' => null,
                'status_tujuan' => $status,
                'fasilitator_tujuan' => $fasilitator?->id,
                'aktor_id' => $kader->id,
            ]);

            if ($fasilitator) {
                $namaMinat = $this->namaMinat($pendampingan);
                $this->notifikasi->kirim(
                    $fasilitator->id,
                    'permintaan_baru',
                    'Permintaan pendampingan baru',
                    "{$kader->name} meminta pendampingan untuk minat: {$namaMinat}.",
                    'pendampingan',
                    $pendampingan->id,
                    "permintaan_baru:{$pendampingan->id}",
                );
            }

            $this->analitik->catat('permintaan_diajukan', $kader, [
                'id_pendampingan' => $pendampingan->id,
                'jumlah_minat' => $kaderMinat->count(),
                'punya_preferensi' => (bool) $pilihan,
                'status_permintaan' => $status,
            ]);

            return $pendampingan;
        });
    }

    public function terima(Pendampingan $pendampingan, User $fasilitator): Pendampingan
    {
        return $this->transaksiDenganKunci(function () use ($pendampingan, $fasilitator) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'menunggu' || $p->fasilitator_id !== $fasilitator->id) {
                throw new StateConflictException(self::PESAN_KONFLIK);
            }

            $profil = FacilitatorProfile::where('user_id', $fasilitator->id)->lockForUpdate()->first();
            $f = User::with('facilitatorProfile')->find($fasilitator->id);
            if (! $f || ! $profil || ! $this->memenuhiSyarat($f, null, $this->rumpunKader($p->kader_id))) {
                $p->update(['status' => 'belum_terhubung', 'fasilitator_id' => null]);
                PendampinganRiwayat::create([
                    'pendampingan_id' => $p->id,
                    'jenis' => 'status',
                    'status_asal' => 'menunggu',
                    'status_tujuan' => 'belum_terhubung',
                    'fasilitator_asal' => $fasilitator->id,
                    'aktor_id' => $fasilitator->id,
                    'alasan' => 'Kapasitas penuh atau cakupan rumpun tidak sesuai',
                ]);

                return $p->fresh();
            }

            $this->aktifkan($p, $f, $fasilitator, 'fasilitator');

            return $p->fresh();
        });
    }

    public function tolak(Pendampingan $pendampingan, User $fasilitator, string $alasan): Pendampingan
    {
        return DB::transaction(function () use ($pendampingan, $fasilitator, $alasan) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'menunggu' || $p->fasilitator_id !== $fasilitator->id) {
                throw new StateConflictException(self::PESAN_KONFLIK);
            }

            $p->update(['status' => 'ditolak', 'alasan_penolakan' => $alasan]);
            PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'status',
                'status_asal' => 'menunggu',
                'status_tujuan' => 'ditolak',
                'fasilitator_asal' => $fasilitator->id,
                'aktor_id' => $fasilitator->id,
                'alasan' => $alasan,
            ]);

            $namaMinat = $this->namaMinat($p);
            $this->notifikasi->kirim(
                $p->kader_id,
                'permintaan_ditolak',
                'Permintaan ditolak',
                "Permintaan pendampinganmu untuk minat {$namaMinat} ditolak. Alasan: {$alasan}",
                'pendampingan',
                $p->id,
                "permintaan_ditolak:{$p->id}",
            );

            return $p->fresh();
        });
    }

    public function tugaskan(Pendampingan $pendampingan, User $admin, string $fasilitatorId, ?string $catatan = null): Pendampingan
    {
        return $this->transaksiDenganKunci(function () use ($pendampingan, $admin, $fasilitatorId, $catatan) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if (! in_array($p->status, Pendampingan::STATUS_NONAKTIF, true)) {
                throw new StateConflictException(self::PESAN_KONFLIK);
            }

            $profil = FacilitatorProfile::where('user_id', $fasilitatorId)->lockForUpdate()->first();
            $f = $profil ? User::with('facilitatorProfile')->find($fasilitatorId) : null;
            if (! $f || ! $profil || ! $this->memenuhiSyarat($f, null, $this->rumpunKader($p->kader_id))) {
                throw ValidationException::withMessages(['fasilitator_id' => 'Fasilitator tidak memenuhi syarat.']);
            }

            $asal = $p->status;
            $fasLama = $p->fasilitator_id;
            $p->update(['status' => 'aktif', 'fasilitator_id' => $f->id, 'active_at' => now()]);
            $this->buatSiklus($p);
            PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'status',
                'status_asal' => $asal,
                'status_tujuan' => 'aktif',
                'fasilitator_asal' => $fasLama,
                'fasilitator_tujuan' => $f->id,
                'aktor_id' => $admin->id,
                'alasan' => $catatan,
            ]);
            PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'penugasan',
                'fasilitator_asal' => $fasLama,
                'fasilitator_tujuan' => $f->id,
                'aktor_id' => $admin->id,
                'alasan' => $catatan,
            ]);

            $namaMinat = $this->namaMinat($p);
            $this->notifikasi->kirim($p->kader_id, 'penugasan_admin', 'Fasilitator ditugaskan', "Admin menugaskan Fasilitator untuk pendampinganmu (minat: {$namaMinat}).", 'pendampingan', $p->id, "penugasan_kader:{$p->id}");
            $this->notifikasi->kirim($f->id, 'penugasan_admin', 'Kader ditugaskan kepada Anda', "Admin menugaskan {$p->kader->name} kepada Anda untuk minat: {$namaMinat}.", 'pendampingan', $p->id, "penugasan_fas:{$p->id}");
            $this->audit->catat($admin, 'tugaskan_fasilitator', 'pendampingan', $p->id, ['status' => $asal, 'fasilitator_id' => $fasLama], ['status' => 'aktif', 'fasilitator_id' => $f->id, 'catatan' => $catatan]);
            $this->analitik->catat('koneksi_diterima', $admin, [
                'id_pendampingan' => $p->id,
                'jumlah_minat' => KaderMinat::where('kader_id', $p->kader_id)->count(),
                'jumlah_hari_sejak_permintaan' => max(0, Waktu::hariKalender($p->created_at)),
                'ditugaskan_oleh' => 'admin',
            ]);

            return $p->fresh();
        });
    }

    public function alihkan(Pendampingan $pendampingan, User $admin, string $fasilitatorBaruId, string $alasan): Pendampingan
    {
        return $this->transaksiDenganKunci(function () use ($pendampingan, $admin, $fasilitatorBaruId, $alasan) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'aktif') {
                throw new StateConflictException(self::PESAN_KONFLIK);
            }
            if ($p->fasilitator_id === $fasilitatorBaruId) {
                throw ValidationException::withMessages(['fasilitator_id' => 'Pilih Fasilitator yang berbeda.']);
            }

            $lama = $p->fasilitator_id;
            $profil = FacilitatorProfile::where('user_id', $fasilitatorBaruId)->lockForUpdate()->first();
            $f = $profil ? User::with('facilitatorProfile')->find($fasilitatorBaruId) : null;
            if (! $f || ! $profil || ! $this->memenuhiSyarat($f, null, $this->rumpunKader($p->kader_id))) {
                throw ValidationException::withMessages(['fasilitator_id' => 'Fasilitator tidak memenuhi syarat.']);
            }

            $p->update(['fasilitator_id' => $f->id]);
            $riwayat = PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'penugasan',
                'status_asal' => 'aktif',
                'status_tujuan' => 'aktif',
                'fasilitator_asal' => $lama,
                'fasilitator_tujuan' => $f->id,
                'aktor_id' => $admin->id,
                'alasan' => $alasan,
            ]);

            $namaMinat = $this->namaMinat($p);
            $this->notifikasi->kirim($p->kader_id, 'pengalihan', 'Fasilitator dialihkan', "Fasilitator pendampinganmu (minat: {$namaMinat}) dialihkan oleh Admin.", 'pendampingan', $p->id, "alihkan_kader:{$riwayat->id}");
            $this->notifikasi->kirim($f->id, 'pengalihan', 'Pendampingan dialihkan kepada Anda', "Admin mengalihkan pendampingan {$p->kader->name} (minat: {$namaMinat}) kepada Anda.", 'pendampingan', $p->id, "alihkan_baru:{$riwayat->id}");
            if ($lama) {
                $this->notifikasi->kirim($lama, 'pengalihan', 'Pendampingan dialihkan', "Pendampingan {$p->kader->name} (minat: {$namaMinat}) telah dialihkan ke Fasilitator lain.", 'pendampingan', $p->id, "alihkan_lama:{$riwayat->id}");
            }
            $this->audit->catat($admin, 'alihkan_fasilitator', 'pendampingan', $p->id, ['fasilitator_id' => $lama], ['fasilitator_id' => $f->id, 'alasan' => $alasan]);

            return $p->fresh();
        });
    }

    public function batalkanKader(Pendampingan $pendampingan, User $kader): Pendampingan
    {
        return DB::transaction(function () use ($pendampingan, $kader) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if ($p->kader_id !== $kader->id || ! in_array($p->status, Pendampingan::STATUS_NONAKTIF, true)) {
                throw new StateConflictException(self::PESAN_KONFLIK);
            }

            $asal = $p->status;
            $p->update([
                'status' => 'dibatalkan',
                'dibatalkan_oleh' => $kader->id,
                'closed_at' => now(),
                'closed_by' => $kader->id,
            ]);
            PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'status',
                'status_asal' => $asal,
                'status_tujuan' => 'dibatalkan',
                'aktor_id' => $kader->id,
            ]);

            if ($p->fasilitator_id) {
                $namaMinat = $this->namaMinat($p);
                $this->notifikasi->kirim($p->fasilitator_id, 'permintaan_dibatalkan', 'Permintaan dibatalkan Kader', "{$kader->name} membatalkan permintaan pendampingan (minat: {$namaMinat}).", 'pendampingan', $p->id, "batal_kader:{$p->id}");
            }

            return $p->fresh();
        });
    }

    public function batalkanAdmin(Pendampingan $pendampingan, User $admin, string $alasan): Pendampingan
    {
        return DB::transaction(function () use ($pendampingan, $admin, $alasan) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if (! in_array($p->status, Pendampingan::STATUS_NONAKTIF, true)) {
                throw new StateConflictException(self::PESAN_KONFLIK);
            }

            $asal = $p->status;
            $p->update([
                'status' => 'dibatalkan',
                'alasan_pembatalan' => $alasan,
                'dibatalkan_oleh' => $admin->id,
                'closed_at' => now(),
                'closed_by' => $admin->id,
            ]);
            PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'status',
                'status_asal' => $asal,
                'status_tujuan' => 'dibatalkan',
                'aktor_id' => $admin->id,
                'alasan' => $alasan,
            ]);

            $namaMinat = $this->namaMinat($p);
            $this->notifikasi->kirim($p->kader_id, 'permintaan_dibatalkan', 'Permintaan dibatalkan Admin', "Permintaan pendampingan (minat: {$namaMinat}) dibatalkan Admin. Alasan: {$alasan}", 'pendampingan', $p->id, "batal_admin_kader:{$p->id}");
            if ($p->fasilitator_id) {
                $this->notifikasi->kirim($p->fasilitator_id, 'permintaan_dibatalkan', 'Permintaan dibatalkan Admin', "Permintaan {$p->kader->name} (minat: {$namaMinat}) dibatalkan Admin. Alasan: {$alasan}", 'pendampingan', $p->id, "batal_admin_fas:{$p->id}");
            }
            $this->audit->catat($admin, 'batalkan_permintaan', 'pendampingan', $p->id, ['status' => $asal], ['status' => 'dibatalkan', 'alasan' => $alasan]);

            return $p->fresh();
        });
    }

    public function akhiri(Pendampingan $pendampingan, User $admin, string $alasan): Pendampingan
    {
        return DB::transaction(function () use ($pendampingan, $admin, $alasan) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'aktif') {
                throw new StateConflictException(self::PESAN_KONFLIK);
            }

            $p->update([
                'status' => 'diakhiri',
                'alasan_pengakhiran' => $alasan,
                'closed_at' => now(),
                'closed_by' => $admin->id,
            ]);
            PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'status',
                'status_asal' => 'aktif',
                'status_tujuan' => 'diakhiri',
                'aktor_id' => $admin->id,
                'alasan' => $alasan,
            ]);

            $siklusAktif = SiklusMinat::where('pendampingan_id', $p->id)->where('status', 'aktif')->lockForUpdate()->get();
            $rujukanService = app(RujukanService::class);
            foreach ($siklusAktif as $siklus) {
                $siklus->asesmen()->whereNull('locked_at')->update(['locked_at' => now()]);
                $rujukanService->batalSistemSiklus($siklus, 'pendampingan diakhiri');
                $siklus->update([
                    'status' => 'diakhiri',
                    'closed_at' => now(),
                    'closed_by' => $admin->id,
                ]);
            }

            $namaMinat = $this->namaMinat($p);
            $this->notifikasi->kirim($p->kader_id, 'pendampingan_diakhiri', 'Pendampingan diakhiri', "Pendampinganmu (minat: {$namaMinat}) diakhiri Admin. Alasan: {$alasan}", 'pendampingan', $p->id, "diakhiri_kader:{$p->id}");
            if ($p->fasilitator_id) {
                $this->notifikasi->kirim($p->fasilitator_id, 'pendampingan_diakhiri', 'Pendampingan diakhiri', "Pendampingan {$p->kader->name} (minat: {$namaMinat}) diakhiri Admin. Alasan: {$alasan}", 'pendampingan', $p->id, "diakhiri_fas:{$p->id}");
            }
            $this->audit->catat($admin, 'akhiri_pendampingan', 'pendampingan', $p->id, ['status' => 'aktif'], ['status' => 'diakhiri', 'alasan' => $alasan]);

            return $p->fresh();
        });
    }

    private function aktifkan(Pendampingan $p, User $fasilitator, User $aktor, string $ditugaskanOleh): void
    {
        $p->update(['status' => 'aktif', 'active_at' => now()]);
        $this->buatSiklus($p);
        PendampinganRiwayat::create([
            'pendampingan_id' => $p->id,
            'jenis' => 'status',
            'status_asal' => 'menunggu',
            'status_tujuan' => 'aktif',
            'fasilitator_tujuan' => $fasilitator->id,
            'aktor_id' => $aktor->id,
        ]);

        $namaMinat = $this->namaMinat($p);
        $this->notifikasi->kirim(
            $p->kader_id,
            'permintaan_diterima',
            'Permintaan diterima',
            "Permintaan pendampinganmu untuk minat {$namaMinat} diterima Fasilitator. Silakan isi asesmen awal setiap siklus minat.",
            'pendampingan',
            $p->id,
            "permintaan_diterima:{$p->id}",
        );
        $this->analitik->catat('koneksi_diterima', $aktor, [
            'id_pendampingan' => $p->id,
            'jumlah_minat' => KaderMinat::where('kader_id', $p->kader_id)->count(),
            'jumlah_hari_sejak_permintaan' => max(0, Waktu::hariKalender($p->created_at)),
            'ditugaskan_oleh' => $ditugaskanOleh,
        ]);
    }

    private function buatSiklus(Pendampingan $p): void
    {
        $daftar = KaderMinat::where('kader_id', $p->kader_id)->get();
        foreach ($daftar as $km) {
            SiklusMinat::create([
                'pendampingan_id' => $p->id,
                'kader_id' => $p->kader_id,
                'kader_minat_id' => $km->id,
                'minat_id' => $km->minat_id,
                'status' => 'aktif',
                'active_at' => now(),
            ]);
        }
    }

    private function namaMinat(Pendampingan $p): string
    {
        $daftar = KaderMinat::with('minat')->where('kader_id', $p->kader_id)->get()->pluck('minat.nama')->filter()->values();

        return $daftar->isEmpty() ? 'terpilih' : $daftar->join(', ');
    }
}
