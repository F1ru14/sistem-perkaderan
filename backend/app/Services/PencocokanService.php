<?php

namespace App\Services;

use App\Exceptions\StateConflictException;
use App\Models\Minat;
use App\Models\Pendampingan;
use App\Models\PendampinganRiwayat;
use App\Models\RencanaPengembangan;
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

    public function bebanAktif(string $fasilitatorId): int
    {
        return Pendampingan::where('fasilitator_id', $fasilitatorId)->where('status', 'aktif')->count();
    }

    public function jumlahUntukKader(string $fasilitatorId, string $kaderId, ?string $kecualiId = null): int
    {
        return Pendampingan::where('fasilitator_id', $fasilitatorId)
            ->where('kader_id', $kaderId)
            ->whereIn('status', ['menunggu', 'aktif'])
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->count();
    }

    public function memenuhiSyarat(User $fasilitator, Minat $minat, string $kaderId, ?string $kecualiId = null): bool
    {
        if ($fasilitator->role !== 'fasilitator' || ! $fasilitator->isActive()) {
            return false;
        }

        $profil = $fasilitator->facilitatorProfile;
        if (! $profil) {
            return false;
        }

        $membina = DB::table('facilitator_minat')
            ->where('fasilitator_id', $fasilitator->id)
            ->where('minat_id', $minat->id)
            ->exists();
        if (! $membina) {
            return false;
        }

        if ($this->bebanAktif($fasilitator->id) >= $profil->kapasitas) {
            return false;
        }

        return $this->jumlahUntukKader($fasilitator->id, $kaderId, $kecualiId) < 2;
    }

    /** @return Collection<int, User> */
    public function kandidatMemenuhiSyarat(Minat $minat, string $kaderId, ?string $kecualiId = null, bool $kunci = false): Collection
    {
        $query = User::query()
            ->where('role', 'fasilitator')
            ->where('status', 'aktif')
            ->whereHas('facilitatorProfile')
            ->whereHas('minatFasilitator', fn ($q) => $q->where('minat.id', $minat->id))
            ->with('facilitatorProfile');

        if ($kunci) {
            $query->lockForUpdate();
        }

        return $query->get()
            ->filter(fn (User $u) => $this->memenuhiSyarat($u, $minat, $kaderId, $kecualiId))
            ->sortBy(fn (User $u) => sprintf('%06d-%s', $this->bebanAktif($u->id), $u->id))
            ->values();
    }

    /**
     * @param  array{minat_ids: array<int, string>, motivasi: array<string, string>, tujuan_awal: array<string, array<int, string>>, fasilitator_pilihan?: array<string, ?string>}  $data
     * @return Collection<int, Pendampingan>
     */
    public function ajukanPermintaan(User $kader, array $data): Collection
    {
        $minatIds = array_values(array_unique($data['minat_ids']));
        $minatList = Minat::whereIn('id', $minatIds)->where('status', 'aktif')->get()->keyBy('id');

        foreach ($minatIds as $minatId) {
            if (! $minatList->has($minatId)) {
                throw ValidationException::withMessages([
                    'minat_ids' => 'Pilih 1–3 minat aktif tanpa duplikat.',
                ]);
            }

            $berjalan = Pendampingan::where('kader_id', $kader->id)
                ->where('minat_id', $minatId)
                ->whereIn('status', Pendampingan::STATUS_OPEN)
                ->exists();
            if ($berjalan) {
                throw new StateConflictException('Minat ini masih memiliki permintaan atau pendampingan yang berjalan.');
            }
        }

        return DB::transaction(function () use ($kader, $data, $minatIds, $minatList) {
            $dibuat = collect();

            foreach ($minatIds as $minatId) {
                $minat = $minatList[$minatId];
                $pilihan = $data['fasilitator_pilihan'][$minatId] ?? null;
                $fasilitator = null;

                if ($pilihan) {
                    $fasilitator = User::whereKey($pilihan)->lockForUpdate()->first();
                    if (! $fasilitator || ! $this->memenuhiSyarat($fasilitator, $minat, $kader->id)) {
                        throw ValidationException::withMessages([
                            "fasilitator_pilihan.$minatId" => 'Fasilitator yang dipilih sudah tidak tersedia. Pilih Fasilitator lain atau gunakan rekomendasi sistem.',
                        ]);
                    }
                } else {
                    $kandidat = $this->kandidatMemenuhiSyarat($minat, $kader->id, null, true);
                    $fasilitator = $kandidat->first();
                }

                $status = $fasilitator ? 'menunggu' : 'belum_terhubung';
                $pendampingan = Pendampingan::create([
                    'kader_id' => $kader->id,
                    'fasilitator_id' => $fasilitator?->id,
                    'minat_id' => $minat->id,
                    'status' => $status,
                    'motivasi' => $data['motivasi'][$minatId],
                    'tujuan_awal' => json_encode(array_values($data['tujuan_awal'][$minatId]), JSON_UNESCAPED_UNICODE),
                ]);

                PendampinganRiwayat::create([
                    'pendampingan_id' => $pendampingan->id,
                    'jenis' => 'status',
                    'status_asal' => null,
                    'status_tujuan' => $status,
                    'fasilitator_tujuan' => $fasilitator?->id,
                    'aktor_id' => $kader->id,
                    'alasan' => null,
                ]);

                if ($fasilitator) {
                    $this->notifikasi->kirim(
                        $fasilitator->id,
                        'permintaan_baru',
                        'Permintaan pendampingan baru',
                        "{$kader->name} meminta pendampingan untuk minat {$minat->nama}.",
                        'pendampingan',
                        $pendampingan->id,
                        "permintaan_baru:{$pendampingan->id}",
                    );
                }

                $this->analitik->catat('minat_dikirim', $kader, [
                    'id_minat' => $minat->id,
                    'id_rumpun' => $minat->rumpun,
                    'punya_preferensi' => (bool) $pilihan,
                    'status_permintaan' => $status,
                ]);

                $dibuat->push($pendampingan);
            }

            return $dibuat;
        });
    }

    public function terima(Pendampingan $pendampingan, User $fasilitator): Pendampingan
    {
        return DB::transaction(function () use ($pendampingan, $fasilitator) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'menunggu' || $p->fasilitator_id !== $fasilitator->id) {
                throw new StateConflictException(self::PESAN_KONFLIK);
            }

            $p->load('minat');
            $f = User::whereKey($fasilitator->id)->lockForUpdate()->firstOrFail();
            $profil = $f->facilitatorProfile;
            $beban = $this->bebanAktif($f->id);

            if ($beban >= ($profil?->kapasitas ?? 0)) {
                $p->update(['status' => 'belum_terhubung', 'fasilitator_id' => null]);
                PendampinganRiwayat::create([
                    'pendampingan_id' => $p->id,
                    'jenis' => 'status',
                    'status_asal' => 'menunggu',
                    'status_tujuan' => 'belum_terhubung',
                    'fasilitator_asal' => $f->id,
                    'aktor_id' => $f->id,
                    'alasan' => 'Kapasitas Fasilitator penuh',
                ]);

                return $p->fresh();
            }

            if (! $this->memenuhiSyarat($f, $p->minat, $p->kader_id, $p->id)) {
                if ($this->jumlahUntukKader($f->id, $p->kader_id, $p->id) >= 2) {
                    throw new StateConflictException(self::PESAN_KONFLIK);
                }
                throw ValidationException::withMessages(['fasilitator_id' => 'Fasilitator tidak memenuhi syarat.']);
            }

            $p->update(['status' => 'aktif', 'active_at' => now()]);
            RencanaPengembangan::firstOrCreate(
                ['pendampingan_id' => $p->id],
                ['status' => 'draf'],
            );
            PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'status',
                'status_asal' => 'menunggu',
                'status_tujuan' => 'aktif',
                'fasilitator_tujuan' => $f->id,
                'aktor_id' => $f->id,
            ]);

            $this->notifikasi->kirim(
                $p->kader_id,
                'permintaan_diterima',
                'Permintaan diterima',
                "Permintaan pendampingan minat {$p->minat->nama} diterima Fasilitator. Silakan isi asesmen awal dan susun rencana.",
                'pendampingan',
                $p->id,
                "permintaan_diterima:{$p->id}",
            );

            $this->analitik->catat('koneksi_diterima', $f, [
                'id_minat' => $p->minat_id,
                'id_rumpun' => $p->minat->rumpun,
                'jumlah_hari_sejak_permintaan' => max(0, Waktu::hariKalender($p->created_at)),
                'ditugaskan_oleh' => 'fasilitator',
            ]);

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

            $p->load('minat');
            $this->notifikasi->kirim(
                $p->kader_id,
                'permintaan_ditolak',
                'Permintaan ditolak',
                "Permintaan pendampingan minat {$p->minat->nama} ditolak. Alasan: {$alasan}",
                'pendampingan',
                $p->id,
                "permintaan_ditolak:{$p->id}",
            );

            return $p->fresh();
        });
    }

    public function tugaskan(Pendampingan $pendampingan, User $admin, string $fasilitatorId, ?string $catatan = null): Pendampingan
    {
        return DB::transaction(function () use ($pendampingan, $admin, $fasilitatorId, $catatan) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if (! in_array($p->status, ['menunggu', 'belum_terhubung', 'ditolak'], true)) {
                throw new StateConflictException(self::PESAN_KONFLIK);
            }

            $p->load('minat');
            $f = User::whereKey($fasilitatorId)->lockForUpdate()->first();
            if (! $f || ! $this->memenuhiSyarat($f, $p->minat, $p->kader_id, $p->id)) {
                throw ValidationException::withMessages(['fasilitator_id' => 'Fasilitator tidak memenuhi syarat.']);
            }

            $asal = $p->status;
            $p->update([
                'status' => 'aktif',
                'fasilitator_id' => $f->id,
                'active_at' => now(),
            ]);
            RencanaPengembangan::firstOrCreate(
                ['pendampingan_id' => $p->id],
                ['status' => 'draf'],
            );
            PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'status',
                'status_asal' => $asal,
                'status_tujuan' => 'aktif',
                'fasilitator_tujuan' => $f->id,
                'aktor_id' => $admin->id,
                'alasan' => $catatan,
            ]);
            PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'penugasan',
                'fasilitator_asal' => null,
                'fasilitator_tujuan' => $f->id,
                'aktor_id' => $admin->id,
                'alasan' => $catatan,
            ]);

            $this->notifikasi->kirim($p->kader_id, 'penugasan_admin', 'Fasilitator ditugaskan', "Admin menugaskan Fasilitator untuk minat {$p->minat->nama}.", 'pendampingan', $p->id, "penugasan:{$p->id}:".now()->timestamp);
            $this->notifikasi->kirim($f->id, 'penugasan_admin', 'Kader ditugaskan kepada Anda', "Admin menugaskan {$p->kader->name} untuk minat {$p->minat->nama}.", 'pendampingan', $p->id, "penugasan_fas:{$p->id}:".now()->timestamp);
            $this->audit->catat($admin, 'tugaskan_fasilitator', 'pendampingan', $p->id, ['status' => $asal, 'fasilitator_id' => null], ['status' => 'aktif', 'fasilitator_id' => $f->id, 'catatan' => $catatan]);
            $this->analitik->catat('koneksi_diterima', $admin, [
                'id_minat' => $p->minat_id,
                'id_rumpun' => $p->minat->rumpun,
                'jumlah_hari_sejak_permintaan' => max(0, Waktu::hariKalender($p->created_at)),
                'ditugaskan_oleh' => 'admin',
            ]);

            return $p->fresh();
        });
    }

    public function alihkan(Pendampingan $pendampingan, User $admin, string $fasilitatorBaruId, string $alasan): Pendampingan
    {
        return DB::transaction(function () use ($pendampingan, $admin, $fasilitatorBaruId, $alasan) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'aktif') {
                throw new StateConflictException(self::PESAN_KONFLIK);
            }
            if ($p->fasilitator_id === $fasilitatorBaruId) {
                throw ValidationException::withMessages(['fasilitator_id' => 'Pilih Fasilitator yang berbeda.']);
            }

            $p->load('minat');
            $lama = $p->fasilitator_id;
            $f = User::whereKey($fasilitatorBaruId)->lockForUpdate()->first();
            if (! $f || ! $this->memenuhiSyarat($f, $p->minat, $p->kader_id, $p->id)) {
                throw ValidationException::withMessages(['fasilitator_id' => 'Fasilitator tidak memenuhi syarat.']);
            }

            $p->update(['fasilitator_id' => $f->id]);
            PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'penugasan',
                'status_asal' => 'aktif',
                'status_tujuan' => 'aktif',
                'fasilitator_asal' => $lama,
                'fasilitator_tujuan' => $f->id,
                'aktor_id' => $admin->id,
                'alasan' => $alasan,
            ]);

            $this->notifikasi->kirim($p->kader_id, 'pengalihan', 'Fasilitator dialihkan', "Fasilitator pendampingan minat {$p->minat->nama} dialihkan oleh Admin.", 'pendampingan', $p->id, "alihkan_kader:{$p->id}:".now()->timestamp);
            $this->notifikasi->kirim($f->id, 'pengalihan', 'Pendampingan dialihkan kepada Anda', "Admin mengalihkan pendampingan {$p->kader->name} minat {$p->minat->nama} kepada Anda.", 'pendampingan', $p->id, "alihkan_baru:{$p->id}:".now()->timestamp);
            if ($lama) {
                $this->notifikasi->kirim($lama, 'pengalihan', 'Pendampingan dialihkan', "Pendampingan {$p->kader->name} minat {$p->minat->nama} telah dialihkan ke Fasilitator lain.", 'pendampingan', $p->id, "alihkan_lama:{$p->id}:".now()->timestamp);
            }
            $this->audit->catat($admin, 'alihkan_fasilitator', 'pendampingan', $p->id, ['fasilitator_id' => $lama], ['fasilitator_id' => $f->id, 'alasan' => $alasan]);

            return $p->fresh();
        });
    }

    public function batalkanKader(Pendampingan $pendampingan, User $kader): Pendampingan
    {
        return DB::transaction(function () use ($pendampingan, $kader) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if ($p->kader_id !== $kader->id || ! in_array($p->status, ['menunggu', 'belum_terhubung', 'ditolak'], true)) {
                throw new StateConflictException(self::PESAN_KONFLIK);
            }

            $asal = $p->status;
            $p->update([
                'status' => 'dibatalkan',
                'dibatalkan_oleh' => $kader->id,
                'closed_at' => now(),
            ]);
            PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'status',
                'status_asal' => $asal,
                'status_tujuan' => 'dibatalkan',
                'aktor_id' => $kader->id,
            ]);

            if ($p->fasilitator_id) {
                $p->load('minat');
                $this->notifikasi->kirim($p->fasilitator_id, 'permintaan_dibatalkan', 'Permintaan dibatalkan Kader', "{$kader->name} membatalkan permintaan minat {$p->minat->nama}.", 'pendampingan', $p->id, "batal_kader:{$p->id}");
            }

            return $p->fresh();
        });
    }

    public function batalkanAdmin(Pendampingan $pendampingan, User $admin, string $alasan): Pendampingan
    {
        return DB::transaction(function () use ($pendampingan, $admin, $alasan) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if (! in_array($p->status, ['menunggu', 'belum_terhubung', 'ditolak'], true)) {
                throw new StateConflictException(self::PESAN_KONFLIK);
            }

            $asal = $p->status;
            $p->update([
                'status' => 'dibatalkan',
                'alasan_pembatalan' => $alasan,
                'dibatalkan_oleh' => $admin->id,
                'closed_at' => now(),
            ]);
            PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'status',
                'status_asal' => $asal,
                'status_tujuan' => 'dibatalkan',
                'aktor_id' => $admin->id,
                'alasan' => $alasan,
            ]);

            $p->load('minat');
            $this->notifikasi->kirim($p->kader_id, 'permintaan_dibatalkan', 'Permintaan dibatalkan Admin', "Permintaan minat {$p->minat->nama} dibatalkan Admin. Alasan: {$alasan}", 'pendampingan', $p->id, "batal_admin_kader:{$p->id}");
            if ($p->fasilitator_id) {
                $this->notifikasi->kirim($p->fasilitator_id, 'permintaan_dibatalkan', 'Permintaan dibatalkan Admin', "Permintaan {$p->kader->name} minat {$p->minat->nama} dibatalkan Admin. Alasan: {$alasan}", 'pendampingan', $p->id, "batal_admin_fas:{$p->id}");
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

            app(RujukanService::class)->batalSistem($p, 'pendampingan ditutup');

            $p->load('minat');
            $this->notifikasi->kirim($p->kader_id, 'pendampingan_diakhiri', 'Pendampingan diakhiri', "Pendampingan minat {$p->minat->nama} diakhiri Admin. Alasan: {$alasan}", 'pendampingan', $p->id, "diakhiri_kader:{$p->id}");
            if ($p->fasilitator_id) {
                $this->notifikasi->kirim($p->fasilitator_id, 'pendampingan_diakhiri', 'Pendampingan diakhiri', "Pendampingan {$p->kader->name} minat {$p->minat->nama} diakhiri Admin. Alasan: {$alasan}", 'pendampingan', $p->id, "diakhiri_fas:{$p->id}");
            }
            $this->audit->catat($admin, 'akhiri_pendampingan', 'pendampingan', $p->id, ['status' => 'aktif'], ['status' => 'diakhiri', 'alasan' => $alasan]);

            return $p->fresh();
        });
    }
}
