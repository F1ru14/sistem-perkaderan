<?php

namespace App\Services;

use App\Exceptions\StateConflictException;
use App\Models\Asesmen;
use App\Models\AsesmenSkor;
use App\Models\Pendampingan;
use App\Models\PendampinganRiwayat;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AsesmenService
{
    public function __construct(
        private NotifikasiService $notifikasi,
        private AnalitikService $analitik,
    ) {}

    /** @param array<string, int|string> $skor */
    public function simpan(Pendampingan $pendampingan, User $kader, string $jenis, array $skor, ?string $komentar): Asesmen
    {
        if (! in_array($jenis, ['awal', 'akhir'], true)) {
            abort(404);
        }
        if ($komentar !== null && mb_strlen($komentar) > 500) {
            throw ValidationException::withMessages(['komentar' => 'Komentar asesmen maksimal 500 karakter.']);
        }

        return DB::transaction(function () use ($pendampingan, $kader, $jenis, $skor, $komentar) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if ($p->kader_id !== $kader->id) {
                abort(403);
            }
            if ($p->status !== 'aktif') {
                throw new StateConflictException('Pendampingan tidak aktif; asesmen hanya dapat dibaca.');
            }
            if ($jenis === 'akhir' && ! $p->review_opened_at) {
                throw new StateConflictException('Asesmen akhir belum tersedia sampai tinjauan akhir siklus dibuka.');
            }

            $existing = Asesmen::where('pendampingan_id', $p->id)->where('jenis', $jenis)->lockForUpdate()->first();
            if ($existing && $existing->isLocked()) {
                throw new StateConflictException('Asesmen sudah terkunci dan tidak dapat disunting.', 'ASSESSMENT_LOCKED');
            }

            $p->load('minat.kompetensi');
            $kompetensi = $p->minat->kompetensi;
            $bersih = [];
            foreach ($kompetensi as $k) {
                $nilai = $skor[$k->id] ?? null;
                if (! is_numeric($nilai) || (int) $nilai != $nilai || (int) $nilai < 1 || (int) $nilai > 5) {
                    throw ValidationException::withMessages(['skor' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.']);
                }
                $bersih[$k->id] = (int) $nilai;
            }

            $baru = $existing === null;
            if ($existing) {
                $existing->update(['komentar' => $komentar]);
                $asesmen = $existing;
            } else {
                $asesmen = Asesmen::create([
                    'pendampingan_id' => $p->id,
                    'jenis' => $jenis,
                    'komentar' => $komentar,
                    'submitted_at' => now(),
                ]);
            }

            AsesmenSkor::where('asesmen_id', $asesmen->id)->delete();
            foreach ($bersih as $kompetensiId => $nilai) {
                AsesmenSkor::create([
                    'asesmen_id' => $asesmen->id,
                    'kompetensi_id' => $kompetensiId,
                    'skor' => $nilai,
                ]);
            }

            if ($baru) {
                if ($p->fasilitator_id) {
                    $label = $jenis === 'awal' ? 'awal' : 'akhir';
                    $this->notifikasi->kirim(
                        $p->fasilitator_id,
                        'asesmen_dikirim',
                        'Asesmen dikirim',
                        "{$kader->name} mengirim asesmen {$label} minat {$p->minat->nama}.",
                        'pendampingan',
                        $p->id,
                        "asesmen_dikirim:{$asesmen->id}",
                    );
                }
                $this->analitik->catat('asesmen_dikirim', $kader, [
                    'jenis_asesmen' => $jenis,
                    'rata_rata_skor' => round(array_sum($bersih) / max(1, count($bersih)), 2),
                ]);
            }

            return $asesmen->fresh('skor');
        });
    }

    public function bukaTinjauan(Pendampingan $pendampingan, User $fasilitator): Pendampingan
    {
        return DB::transaction(function () use ($pendampingan, $fasilitator) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'aktif' || $p->fasilitator_id !== $fasilitator->id) {
                throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
            }
            if ($p->review_opened_at) {
                throw new StateConflictException('Tinjauan akhir siklus sudah dibuka.');
            }
            $p->load('rencana', 'minat');
            $asesmenAwal = $p->asesmen()->where('jenis', 'awal')->exists();
            if (! $asesmenAwal) {
                throw new StateConflictException('Asesmen awal kader belum dikirim.', 'REVIEW_NOT_READY');
            }
            if (! $p->rencana || $p->rencana->status !== 'aktif') {
                throw new StateConflictException('Rencana pengembangan belum diterbitkan.', 'REVIEW_NOT_READY');
            }

            $p->update(['review_opened_at' => now()]);
            $this->notifikasi->kirim(
                $p->kader_id,
                'tinjauan_dibuka',
                'Tinjauan akhir siklus dibuka',
                "Fasilitator membuka tinjauan akhir siklus minat {$p->minat->nama}. Silakan isi asesmen akhir.",
                'pendampingan',
                $p->id,
                "tinjauan_dibuka:{$p->id}",
            );

            return $p->fresh();
        });
    }

    public function tutupTinjauan(Pendampingan $pendampingan, User $fasilitator, string $komentar, bool $konfirmasiTanpaAkhir = false): Pendampingan
    {
        if (mb_strlen(trim($komentar)) < 5 || mb_strlen(trim($komentar)) > 500) {
            throw ValidationException::withMessages(['komentar_tinjauan' => 'Komentar tinjauan wajib diisi (5–500 karakter).']);
        }

        return DB::transaction(function () use ($pendampingan, $fasilitator, $komentar, $konfirmasiTanpaAkhir) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'aktif' || $p->fasilitator_id !== $fasilitator->id) {
                throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
            }
            if (! $p->review_opened_at) {
                throw new StateConflictException('Tinjauan akhir siklus belum dibuka.');
            }
            $adaAkhir = Asesmen::where('pendampingan_id', $p->id)->where('jenis', 'akhir')->exists();
            if (! $adaAkhir && ! $konfirmasiTanpaAkhir) {
                throw new StateConflictException(
                    'Asesmen akhir kader belum dikirim. Menutup tinjauan akan membuat asesmen akhir tidak dapat diisi.',
                    'KONFIRMASI_DIPERLUKAN',
                    ['alasan' => 'asesmen_akhir_belum_dikirim'],
                );
            }

            $p->update([
                'status' => 'selesai',
                'review_comment' => $komentar,
                'review_closed_at' => now(),
                'closed_at' => now(),
                'closed_by' => $fasilitator->id,
            ]);

            if ($p->rencana && $p->rencana->status === 'aktif') {
                $p->rencana->update(['status' => 'selesai', 'completed_at' => now()]);
            }
            Asesmen::where('pendampingan_id', $p->id)->whereNull('locked_at')->update(['locked_at' => now()]);

            PendampinganRiwayat::create([
                'pendampingan_id' => $p->id,
                'jenis' => 'status',
                'status_asal' => 'aktif',
                'status_tujuan' => 'selesai',
                'aktor_id' => $fasilitator->id,
                'alasan' => $komentar,
            ]);

            app(RujukanService::class)->batalSistem($p, 'pendampingan ditutup');

            return $p->fresh();
        });
    }

    /**
     * @return array<int, array{kompetensi: string, awal: int, akhir: int, selisih: int, meningkat: bool}>|null
     */
    public function perbandingan(Pendampingan $pendampingan): ?array
    {
        $asesmen = Asesmen::with('skor')
            ->where('pendampingan_id', $pendampingan->id)
            ->get()
            ->keyBy('jenis');

        $awal = $asesmen->get('awal');
        $akhir = $asesmen->get('akhir');
        if (! $awal || ! $akhir) {
            return null;
        }

        $skorAwal = $awal->skor->pluck('skor', 'kompetensi_id');
        $skorAkhir = $akhir->skor->pluck('skor', 'kompetensi_id');
        $kompetensi = $pendampingan->minat->kompetensi;

        $hasil = [];
        foreach ($kompetensi as $k) {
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
}
