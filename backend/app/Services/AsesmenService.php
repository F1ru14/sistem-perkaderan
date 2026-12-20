<?php

namespace App\Services;

use App\Exceptions\StateConflictException;
use App\Models\Asesmen;
use App\Models\AsesmenSkor;
use App\Models\KaderMinat;
use App\Models\KaderProfile;
use App\Models\Pendampingan;
use App\Models\RujukanMentor;
use App\Models\SiklusMinat;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AsesmenService
{
    public function __construct(
        private NotifikasiService $notifikasi,
        private AnalitikService $analitik,
    ) {}

    public function kirim(SiklusMinat $siklus, User $kader, string $jenis, array $skor, ?string $komentar): Asesmen
    {
        if (! in_array($jenis, ['awal', 'akhir'], true)) {
            abort(404);
        }
        if ($komentar !== null && mb_strlen($komentar) > 500) {
            throw ValidationException::withMessages(['komentar' => 'Komentar asesmen maksimal 500 karakter.']);
        }

        return DB::transaction(function () use ($siklus, $kader, $jenis, $skor, $komentar) {
            $s = SiklusMinat::whereKey($siklus->id)->lockForUpdate()->firstOrFail();
            $p = Pendampingan::whereKey($s->pendampingan_id)->lockForUpdate()->firstOrFail();
            if ($s->kader_id !== $kader->id) {
                abort(403, 'Anda tidak berwenang mengakses halaman ini.');
            }
            if ($p->status !== 'aktif' || $s->status !== 'aktif') {
                throw new StateConflictException('Siklus atau pendampingan tidak aktif; asesmen hanya dapat dibaca.');
            }
            if ($jenis === 'akhir' && ! $s->review_opened_at) {
                throw new StateConflictException('Asesmen akhir belum tersedia sampai tinjauan akhir siklus dibuka.');
            }
            $existing = Asesmen::where('siklus_minat_id', $s->id)->where('jenis', $jenis)->lockForUpdate()->first();
            if ($existing) {
                if ($existing->isLocked()) {
                    throw new StateConflictException('Asesmen sudah terkunci dan tidak dapat disunting.', 'ASSESSMENT_LOCKED');
                }
                throw new StateConflictException('Asesmen sudah dikirim. Gunakan pembaruan asesmen.');
            }

            $bersih = $this->validasiSkor($s, $skor);
            $asesmen = Asesmen::create([
                'siklus_minat_id' => $s->id,
                'jenis' => $jenis,
                'komentar' => $komentar,
                'submitted_at' => now(),
            ]);
            $this->tulisSkor($asesmen, $bersih);

            if ($p->fasilitator_id) {
                $s->load('minat');
                $label = $jenis === 'awal' ? 'awal' : 'akhir';
                $this->notifikasi->kirim(
                    $p->fasilitator_id,
                    'asesmen_dikirim',
                    'Asesmen dikirim',
                    "{$kader->name} mengirim asesmen {$label} minat {$s->minat->nama}.",
                    'pendampingan',
                    $p->id,
                    "asesmen_dikirim:{$asesmen->id}",
                );
            }
            $this->analitik->catat('asesmen_dikirim', $kader, [
                'jenis_asesmen' => $jenis,
                'rata_rata_skor' => round(array_sum($bersih) / max(1, count($bersih)), 2),
            ]);

            return $asesmen->fresh('skor');
        });
    }

    public function sunting(Asesmen $asesmen, User $kader, array $skor, ?string $komentar): Asesmen
    {
        if ($komentar !== null && mb_strlen($komentar) > 500) {
            throw ValidationException::withMessages(['komentar' => 'Komentar asesmen maksimal 500 karakter.']);
        }

        return DB::transaction(function () use ($asesmen, $kader, $skor, $komentar) {
            $a = Asesmen::whereKey($asesmen->id)->lockForUpdate()->firstOrFail();
            $s = SiklusMinat::whereKey($a->siklus_minat_id)->lockForUpdate()->firstOrFail();
            $p = Pendampingan::whereKey($s->pendampingan_id)->lockForUpdate()->firstOrFail();
            if ($s->kader_id !== $kader->id) {
                abort(403, 'Anda tidak berwenang mengakses halaman ini.');
            }
            if ($a->isLocked()) {
                throw new StateConflictException('Asesmen sudah terkunci dan tidak dapat disunting.', 'ASSESSMENT_LOCKED');
            }
            if ($p->status !== 'aktif' || $s->status !== 'aktif') {
                throw new StateConflictException('Siklus atau pendampingan tidak aktif; asesmen hanya dapat dibaca.');
            }

            $bersih = $this->validasiSkor($s, $skor);
            $a->update(['komentar' => $komentar]);
            AsesmenSkor::where('asesmen_id', $a->id)->delete();
            $this->tulisSkor($a, $bersih);

            return $a->fresh('skor');
        });
    }

    public function bukaTinjauan(SiklusMinat $siklus, User $fasilitator): SiklusMinat
    {
        return DB::transaction(function () use ($siklus, $fasilitator) {
            $s = SiklusMinat::whereKey($siklus->id)->lockForUpdate()->firstOrFail();
            $p = Pendampingan::whereKey($s->pendampingan_id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'aktif' || $p->fasilitator_id !== $fasilitator->id) {
                throw new StateConflictException('Pendampingan tidak aktif atau Anda bukan Fasilitator saat ini.');
            }
            if ($s->status !== 'aktif') {
                throw new StateConflictException('Siklus minat tidak aktif.');
            }
            if ($s->review_opened_at) {
                throw new StateConflictException('Tinjauan akhir siklus sudah dibuka.');
            }

            $s->load('minat');
            $kurang = [];
            if (! Asesmen::where('siklus_minat_id', $s->id)->where('jenis', 'awal')->exists()) {
                $kurang[] = 'asesmen_awal_belum_dikirim';
            }
            $siap = KaderProfile::where('user_id', $s->kader_id)->value('siap_rujukan');
            if (! $siap) {
                $kurang[] = 'belum_siap_rujukan';
            }
            $rujukanRefleksi = RujukanMentor::where('siklus_minat_id', $s->id)
                ->where('status', 'selesai')
                ->with('refleksi')
                ->get()
                ->contains(fn (RujukanMentor $r) => $r->refleksi
                    && filled($r->refleksi->isi)
                    && ! empty($r->refleksi->rencana_aksi));
            if (! $rujukanRefleksi) {
                $kurang[] = 'rujukan_selesai_belum_direfleksikan';
            }
            if ($kurang !== []) {
                $pesan = match (true) {
                    in_array('asesmen_awal_belum_dikirim', $kurang, true) && count($kurang) === 1 => 'Asesmen awal kader belum dikirim.',
                    in_array('belum_siap_rujukan', $kurang, true) && count($kurang) === 1 => 'Kader belum menyelesaikan 3 penugasan.',
                    default => 'Selesaikan minimal satu rujukan Mentor dan refleksi Kader sebelum menutup siklus.',
                };
                throw new StateConflictException($pesan, 'REVIEW_NOT_READY', ['syarat_kurang' => $kurang]);
            }

            $s->update(['review_opened_at' => now()]);
            $this->notifikasi->kirim(
                $p->kader_id,
                'tinjauan_dibuka',
                'Tinjauan akhir siklus dibuka',
                "Fasilitator membuka tinjauan akhir siklus minat {$s->minat->nama}. Silakan isi asesmen akhir.",
                'pendampingan',
                $p->id,
                "tinjauan_dibuka:{$s->id}",
            );

            return $s->fresh();
        });
    }

    public function tutupTinjauan(SiklusMinat $siklus, User $fasilitator, string $komentar, bool $konfirmasiTanpaAkhir = false): SiklusMinat
    {
        $komentar = trim($komentar);
        if (mb_strlen($komentar) < 5 || mb_strlen($komentar) > 500) {
            throw ValidationException::withMessages(['komentar_tinjauan' => 'Komentar tinjauan wajib diisi (5–500 karakter).']);
        }

        return DB::transaction(function () use ($siklus, $fasilitator, $komentar, $konfirmasiTanpaAkhir) {
            $s = SiklusMinat::whereKey($siklus->id)->lockForUpdate()->firstOrFail();
            $p = Pendampingan::whereKey($s->pendampingan_id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'aktif' || $p->fasilitator_id !== $fasilitator->id) {
                throw new StateConflictException('Pendampingan tidak aktif atau Anda bukan Fasilitator saat ini.');
            }
            if ($s->status !== 'aktif') {
                throw new StateConflictException('Siklus minat tidak aktif.');
            }
            if (! $s->review_opened_at) {
                throw new StateConflictException('Tinjauan akhir siklus belum dibuka.');
            }
            $adaAkhir = Asesmen::where('siklus_minat_id', $s->id)->where('jenis', 'akhir')->exists();
            if (! $adaAkhir && ! $konfirmasiTanpaAkhir) {
                throw new StateConflictException(
                    'Asesmen akhir kader belum dikirim. Menutup tinjauan akan membuat asesmen akhir tidak dapat diisi.',
                    'KONFIRMASI_DIPERLUKAN',
                    ['alasan' => 'asesmen_akhir_belum_dikirim'],
                );
            }

            Asesmen::where('siklus_minat_id', $s->id)->whereNull('locked_at')->update(['locked_at' => now()]);
            app(RujukanService::class)->batalSistemSiklus($s, 'siklus minat ditutup');
            $s->update([
                'status' => 'selesai',
                'review_comment' => $komentar,
                'review_closed_at' => now(),
                'closed_at' => now(),
                'closed_by' => $fasilitator->id,
            ]);

            return $s->fresh();
        });
    }

    public function mulaiSiklusBaru(KaderMinat $kaderMinat, User $kader): SiklusMinat
    {
        return DB::transaction(function () use ($kaderMinat, $kader) {
            $km = KaderMinat::whereKey($kaderMinat->id)->lockForUpdate()->firstOrFail();
            if ($km->kader_id !== $kader->id) {
                abort(403, 'Anda tidak berwenang mengakses halaman ini.');
            }
            $p = Pendampingan::where('kader_id', $kader->id)->where('status', 'aktif')->lockForUpdate()->first();
            if (! $p) {
                throw new StateConflictException('Pendampingan tidak aktif.');
            }
            $aktif = SiklusMinat::where('kader_id', $kader->id)
                ->where('minat_id', $km->minat_id)
                ->where('status', 'aktif')
                ->exists();
            if ($aktif) {
                throw new StateConflictException('Siklus minat untuk minat ini masih aktif.');
            }
            $terakhir = SiklusMinat::where('kader_minat_id', $km->id)->orderByDesc('created_at')->first();
            if (! $terakhir || ! in_array($terakhir->status, ['selesai', 'diakhiri'], true)) {
                throw new StateConflictException('Siklus minat sebelumnya belum selesai.');
            }

            $siklus = SiklusMinat::create([
                'pendampingan_id' => $p->id,
                'kader_id' => $kader->id,
                'kader_minat_id' => $km->id,
                'minat_id' => $km->minat_id,
                'status' => 'aktif',
                'active_at' => now(),
            ]);
            $siklus->load('minat');
            if ($p->fasilitator_id) {
                $this->notifikasi->kirim(
                    $p->fasilitator_id,
                    'siklus_baru',
                    'Siklus minat baru dimulai',
                    "{$kader->name} memulai siklus baru untuk minat {$siklus->minat->nama}.",
                    'pendampingan',
                    $p->id,
                    "siklus_baru:{$siklus->id}",
                );
            }

            return $siklus;
        });
    }

    /**
     * @return array<int, array{kompetensi: string, awal: int, akhir: int, selisih: int, meningkat: bool}>|null
     */
    public function perbandingan(SiklusMinat $siklus): ?array
    {
        $asesmen = Asesmen::with('skor')
            ->where('siklus_minat_id', $siklus->id)
            ->get()
            ->keyBy('jenis');

        $awal = $asesmen->get('awal');
        $akhir = $asesmen->get('akhir');
        if (! $awal || ! $akhir) {
            return null;
        }
        $siklus->loadMissing('minat.kompetensi');
        $skorAwal = $awal->skor->pluck('skor', 'kompetensi_id');
        $skorAkhir = $akhir->skor->pluck('skor', 'kompetensi_id');

        $hasil = [];
        foreach ($siklus->minat->kompetensi as $k) {
            if (! $skorAwal->has($k->id) || ! $skorAkhir->has($k->id)) {
                continue;
            }
            $a = (int) $skorAwal[$k->id];
            $b = (int) $skorAkhir[$k->id];
            $hasil[] = [
                'kompetensi' => $k->nama,
                'awal' => $a,
                'akhir' => $b,
                'selisih' => $b - $a,
                'meningkat' => ($b - $a) >= 1,
            ];
        }

        return $hasil;
    }

    /** @param array<string, int|string> $skor */
    private function validasiSkor(SiklusMinat $siklus, array $skor): array
    {
        $siklus->load('minat.kompetensi');
        $kompetensi = $siklus->minat->kompetensi;
        if (count($skor) !== $kompetensi->count()) {
            throw ValidationException::withMessages(['skor' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.']);
        }
        $bersih = [];
        foreach ($kompetensi as $k) {
            $nilai = $skor[$k->id] ?? null;
            if (! is_numeric($nilai) || (int) $nilai != $nilai || (int) $nilai < 1 || (int) $nilai > 5) {
                throw ValidationException::withMessages(['skor' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.']);
            }
            $bersih[$k->id] = (int) $nilai;
        }

        return $bersih;
    }

    /** @param array<string, int> $bersih */
    private function tulisSkor(Asesmen $asesmen, array $bersih): void
    {
        foreach ($bersih as $kompetensiId => $nilai) {
            AsesmenSkor::create([
                'asesmen_id' => $asesmen->id,
                'kompetensi_id' => $kompetensiId,
                'skor' => $nilai,
            ]);
        }
    }
}
