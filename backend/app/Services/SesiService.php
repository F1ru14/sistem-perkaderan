<?php

namespace App\Services;

use App\Exceptions\StateConflictException;
use App\Models\CatatanSesi;
use App\Models\Pendampingan;
use App\Models\RefleksiSesi;
use App\Models\User;
use App\Support\Waktu;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SesiService
{
    public function __construct(
        private NotifikasiService $notifikasi,
        private AuditService $audit,
        private AnalitikService $analitik,
    ) {}

    public function catat(Pendampingan $pendampingan, User $fasilitator, array $data): CatatanSesi
    {
        return DB::transaction(function () use ($pendampingan, $fasilitator, $data) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'aktif' || $p->fasilitator_id !== $fasilitator->id) {
                throw new StateConflictException('Pendampingan tidak aktif atau Anda bukan Fasilitator saat ini.');
            }
            $this->validasiTanggal($data);

            $sebelumnya = CatatanSesi::where('pendampingan_id', $p->id)->max('tanggal_sesi');
            $sesi = CatatanSesi::create([
                'pendampingan_id' => $p->id,
                'fasilitator_id' => $fasilitator->id,
                'tanggal_sesi' => $data['tanggal_sesi'],
                'moda' => $data['moda'],
                'topik' => $data['topik'],
                'catatan_pembahasan' => $data['catatan_pembahasan'],
                'tindak_lanjut' => $data['tindak_lanjut'] ?? null,
                'tanggal_sesi_berikutnya' => $data['tanggal_sesi_berikutnya'] ?? null,
            ]);

            $p->load('minat');
            $this->notifikasi->kirim(
                $p->kader_id,
                'sesi_baru',
                'Catatan sesi baru',
                "Fasilitator mencatat sesi pendampingan minat {$p->minat->nama}.",
                'pendampingan',
                $p->id,
                "sesi_baru:{$sesi->id}",
            );
            $this->analitik->catat('sesi_dicatat', $fasilitator, [
                'id_pendampingan' => $p->id,
                'jumlah_hari_sejak_sesi_sebelumnya' => $sebelumnya ? max(0, Waktu::hariKalender($sebelumnya, $data['tanggal_sesi'])) : null,
            ]);

            return $sesi;
        });
    }

    public function sunting(CatatanSesi $sesi, User $fasilitator, array $data): CatatanSesi
    {
        return DB::transaction(function () use ($sesi, $fasilitator, $data) {
            $s = CatatanSesi::whereKey($sesi->id)->lockForUpdate()->firstOrFail();
            $s->load('pendampingan');
            if ($s->pendampingan->status !== 'aktif' || $s->pendampingan->fasilitator_id !== $fasilitator->id) {
                throw new StateConflictException('Pendampingan tidak aktif atau Anda bukan Fasilitator saat ini.');
            }
            $this->validasiTanggal($data);

            $sebelum = $s->only(['tanggal_sesi', 'moda', 'topik', 'catatan_pembahasan', 'tindak_lanjut', 'tanggal_sesi_berikutnya']);
            $s->update([
                'tanggal_sesi' => $data['tanggal_sesi'],
                'moda' => $data['moda'],
                'topik' => $data['topik'],
                'catatan_pembahasan' => $data['catatan_pembahasan'],
                'tindak_lanjut' => $data['tindak_lanjut'] ?? null,
                'tanggal_sesi_berikutnya' => $data['tanggal_sesi_berikutnya'] ?? null,
                'disunting_pada' => now(),
            ]);
            $this->audit->catat($fasilitator, 'sunting_sesi', 'catatan_sesi', $s->id, $sebelum, $s->only(array_keys($sebelum)));

            return $s->fresh();
        });
    }

    public function refleksi(CatatanSesi $sesi, User $kader, string $isi): RefleksiSesi
    {
        if (mb_strlen($isi) > 500) {
            throw ValidationException::withMessages(['isi' => 'Refleksi maksimal 500 karakter.']);
        }

        return DB::transaction(function () use ($sesi, $kader, $isi) {
            $s = CatatanSesi::whereKey($sesi->id)->lockForUpdate()->firstOrFail();
            $s->load('pendampingan');
            if ($s->pendampingan->kader_id !== $kader->id) {
                abort(403);
            }
            if ($s->pendampingan->status !== 'aktif') {
                throw new StateConflictException('Pendampingan telah selesai/diakhiri. Data hanya dapat dibaca.');
            }

            return RefleksiSesi::updateOrCreate(
                ['catatan_sesi_id' => $s->id],
                ['kader_id' => $kader->id, 'isi' => $isi],
            );
        });
    }

    private function validasiTanggal(array $data): void
    {
        if ($data['tanggal_sesi'] > Waktu::today()->toDateString()) {
            throw ValidationException::withMessages(['tanggal_sesi' => 'Tanggal sesi tidak boleh di masa depan.']);
        }
        if (! empty($data['tanggal_sesi_berikutnya']) && $data['tanggal_sesi_berikutnya'] <= Waktu::today()->toDateString()) {
            throw ValidationException::withMessages(['tanggal_sesi_berikutnya' => 'Tanggal sesi berikutnya harus di masa depan.']);
        }
    }
}
