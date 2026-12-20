<?php

namespace App\Services;

use App\Exceptions\StateConflictException;
use App\Models\KaderProfile;
use App\Models\Pendampingan;
use App\Models\PenugasanKader;
use App\Models\PenugasanRiwayat;
use App\Models\User;
use App\Support\Waktu;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenugasanService
{
    public function __construct(
        private NotifikasiService $notifikasi,
        private AnalitikService $analitik,
    ) {}

    public function tambah(Pendampingan $pendampingan, User $fasilitator, array $data): PenugasanKader
    {
        return DB::transaction(function () use ($pendampingan, $fasilitator, $data) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            $this->pastikanFasilitatorAktif($p, $fasilitator);
            $daftar = PenugasanKader::where('pendampingan_id', $p->id)->lockForUpdate()->get();
            if ($daftar->count() >= 3) {
                throw ValidationException::withMessages(['judul' => 'Maksimal 3 penugasan per Kader.']);
            }
            $terpakai = $daftar->pluck('slot')->all();
            $slot = collect([1, 2, 3])->first(fn ($s) => ! in_array($s, $terpakai, true));
            if (! $slot) {
                throw ValidationException::withMessages(['judul' => 'Maksimal 3 penugasan per Kader.']);
            }
            $this->pastikanTenggat($data['tenggat']);

            $penugasan = PenugasanKader::create([
                'pendampingan_id' => $p->id,
                'slot' => $slot,
                'judul' => trim((string) $data['judul']),
                'instruksi' => trim((string) $data['instruksi']),
                'hasil_diharapkan' => trim((string) $data['hasil_diharapkan']),
                'tenggat' => $data['tenggat'],
                'status' => 'diberikan',
                'dibuat_oleh' => $fasilitator->id,
            ]);
            PenugasanRiwayat::create([
                'penugasan_id' => $penugasan->id,
                'jenis' => 'konten',
                'nilai_lama' => null,
                'nilai_baru' => json_encode($penugasan->only(['judul', 'instruksi', 'hasil_diharapkan', 'tenggat']), JSON_UNESCAPED_UNICODE),
                'aktor_id' => $fasilitator->id,
            ]);

            $this->notifikasi->kirim(
                $p->kader_id,
                'penugasan_diberikan',
                'Penugasan baru',
                "Fasilitator memberi penugasan baru: {$penugasan->judul}.",
                'pendampingan',
                $p->id,
                "penugasan_diberikan:{$penugasan->id}",
            );
            $this->analitik->catat('penugasan_dibuat', $fasilitator, [
                'id_pendampingan' => $p->id,
                'slot' => $slot,
            ]);

            return $penugasan->fresh(['riwayat.aktor', 'peninjau']);
        });
    }

    public function ubah(PenugasanKader $penugasan, User $fasilitator, array $data): PenugasanKader
    {
        return DB::transaction(function () use ($penugasan, $fasilitator, $data) {
            $t = PenugasanKader::whereKey($penugasan->id)->lockForUpdate()->firstOrFail();
            $p = Pendampingan::whereKey($t->pendampingan_id)->lockForUpdate()->firstOrFail();
            $this->pastikanFasilitatorAktif($p, $fasilitator);
            if ($t->status !== 'diberikan') {
                throw new StateConflictException('Penugasan sudah dikirim Kader dan tidak dapat diubah.');
            }
            if (array_key_exists('tenggat', $data)) {
                $this->pastikanTenggat($data['tenggat']);
            }

            $lama = $t->only(['judul', 'instruksi', 'hasil_diharapkan', 'tenggat']);
            if (isset($data['judul'])) {
                $t->judul = trim((string) $data['judul']);
            }
            if (isset($data['instruksi'])) {
                $t->instruksi = trim((string) $data['instruksi']);
            }
            if (isset($data['hasil_diharapkan'])) {
                $t->hasil_diharapkan = trim((string) $data['hasil_diharapkan']);
            }
            if (isset($data['tenggat'])) {
                $t->tenggat = $data['tenggat'];
            }
            $t->save();

            PenugasanRiwayat::create([
                'penugasan_id' => $t->id,
                'jenis' => 'konten',
                'nilai_lama' => json_encode($lama, JSON_UNESCAPED_UNICODE),
                'nilai_baru' => json_encode($t->only(['judul', 'instruksi', 'hasil_diharapkan', 'tenggat']), JSON_UNESCAPED_UNICODE),
                'aktor_id' => $fasilitator->id,
            ]);

            return $t->fresh(['riwayat.aktor', 'peninjau']);
        });
    }

    public function hapus(PenugasanKader $penugasan, User $fasilitator): void
    {
        DB::transaction(function () use ($penugasan, $fasilitator) {
            $t = PenugasanKader::whereKey($penugasan->id)->lockForUpdate()->firstOrFail();
            $p = Pendampingan::whereKey($t->pendampingan_id)->lockForUpdate()->firstOrFail();
            $this->pastikanFasilitatorAktif($p, $fasilitator);
            if ($t->status !== 'diberikan') {
                throw new StateConflictException('Penugasan sudah dikirim Kader dan tidak dapat diubah.');
            }
            PenugasanRiwayat::where('penugasan_id', $t->id)->delete();
            $t->delete();
        });
    }

    public function kirim(PenugasanKader $penugasan, User $kader, array $data): PenugasanKader
    {
        return DB::transaction(function () use ($penugasan, $kader, $data) {
            $t = PenugasanKader::whereKey($penugasan->id)->lockForUpdate()->firstOrFail();
            $p = Pendampingan::whereKey($t->pendampingan_id)->lockForUpdate()->firstOrFail();
            if ($p->kader_id !== $kader->id) {
                abort(403, 'Anda tidak berwenang mengakses halaman ini.');
            }
            if ($p->status !== 'aktif') {
                throw new StateConflictException('Pendampingan tidak aktif; penugasan hanya dapat dibaca.');
            }
            if (! in_array($t->status, ['diberikan', 'revisi', 'dikumpulkan'], true)) {
                throw new StateConflictException('Penugasan sudah diterima dan tidak dapat diubah.');
            }
            $catatanKader = trim((string) $data['catatan_kader']);
            if (mb_strlen($catatanKader) < 10 || mb_strlen($catatanKader) > 1000) {
                throw ValidationException::withMessages(['catatan_kader' => 'Catatan hasil wajib diisi (10–1000 karakter).']);
            }

            $lama = $t->only(['status', 'catatan_kader', 'tautan_bukti']);
            $t->update([
                'catatan_kader' => $catatanKader,
                'tautan_bukti' => filled($data['tautan_bukti'] ?? null) ? trim((string) $data['tautan_bukti']) : null,
                'status' => 'dikumpulkan',
                'dikumpulkan_pada' => now(),
            ]);
            $riwayat = PenugasanRiwayat::create([
                'penugasan_id' => $t->id,
                'jenis' => 'kiriman',
                'nilai_lama' => json_encode($lama, JSON_UNESCAPED_UNICODE),
                'nilai_baru' => json_encode($t->only(['status', 'catatan_kader', 'tautan_bukti']), JSON_UNESCAPED_UNICODE),
                'aktor_id' => $kader->id,
            ]);

            if ($p->fasilitator_id) {
                $this->notifikasi->kirim(
                    $p->fasilitator_id,
                    'penugasan_dikumpulkan',
                    'Penugasan dikumpulkan',
                    "{$kader->name} mengirim hasil penugasan \"{$t->judul}\".",
                    'pendampingan',
                    $p->id,
                    "penugasan_dikumpulkan:{$riwayat->id}",
                );
            }

            return $t->fresh(['riwayat.aktor', 'peninjau']);
        });
    }

    public function terima(PenugasanKader $penugasan, User $fasilitator): PenugasanKader
    {
        return DB::transaction(function () use ($penugasan, $fasilitator) {
            $t = PenugasanKader::whereKey($penugasan->id)->lockForUpdate()->firstOrFail();
            $p = Pendampingan::whereKey($t->pendampingan_id)->lockForUpdate()->firstOrFail();
            $this->pastikanFasilitatorAktif($p, $fasilitator);
            if ($t->status !== 'dikumpulkan') {
                throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
            }
            $t->update([
                'status' => 'diterima',
                'ditinjau_pada' => now(),
                'ditinjau_oleh' => $fasilitator->id,
            ]);
            $riwayat = PenugasanRiwayat::create([
                'penugasan_id' => $t->id,
                'jenis' => 'status',
                'nilai_lama' => 'dikumpulkan',
                'nilai_baru' => 'diterima',
                'aktor_id' => $fasilitator->id,
            ]);

            $diterima = PenugasanKader::where('pendampingan_id', $p->id)->where('status', 'diterima')->count();
            if ($diterima >= 3) {
                KaderProfile::where('user_id', $p->kader_id)->update(['siap_rujukan' => true]);
            }

            $this->notifikasi->kirim(
                $p->kader_id,
                'penugasan_diterima',
                'Penugasan diterima',
                "Penugasan \"{$t->judul}\" telah diterima Fasilitator.",
                'pendampingan',
                $p->id,
                "penugasan_diterima:{$riwayat->id}",
            );

            return $t->fresh(['riwayat.aktor', 'peninjau']);
        });
    }

    public function mintaRevisi(PenugasanKader $penugasan, User $fasilitator, string $umpanBalik): PenugasanKader
    {
        $umpanBalik = trim($umpanBalik);
        if (mb_strlen($umpanBalik) < 5 || mb_strlen($umpanBalik) > 500) {
            throw ValidationException::withMessages(['umpan_balik' => 'Umpan balik revisi wajib diisi (5–500 karakter).']);
        }

        return DB::transaction(function () use ($penugasan, $fasilitator, $umpanBalik) {
            $t = PenugasanKader::whereKey($penugasan->id)->lockForUpdate()->firstOrFail();
            $p = Pendampingan::whereKey($t->pendampingan_id)->lockForUpdate()->firstOrFail();
            $this->pastikanFasilitatorAktif($p, $fasilitator);
            if ($t->status !== 'dikumpulkan') {
                throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
            }
            $t->update([
                'status' => 'revisi',
                'umpan_balik' => $umpanBalik,
                'ditinjau_pada' => now(),
                'ditinjau_oleh' => $fasilitator->id,
            ]);
            $riwayat = PenugasanRiwayat::create([
                'penugasan_id' => $t->id,
                'jenis' => 'status',
                'nilai_lama' => 'dikumpulkan',
                'nilai_baru' => 'revisi',
                'aktor_id' => $fasilitator->id,
            ]);

            $this->notifikasi->kirim(
                $p->kader_id,
                'penugasan_revisi',
                'Permintaan revisi penugasan',
                "Fasilitator meminta revisi penugasan \"{$t->judul}\". Umpan balik: {$umpanBalik}",
                'pendampingan',
                $p->id,
                "penugasan_revisi:{$riwayat->id}",
            );

            return $t->fresh(['riwayat.aktor', 'peninjau']);
        });
    }

    private function pastikanFasilitatorAktif(Pendampingan $p, User $fasilitator): void
    {
        if ($p->status !== 'aktif' || $p->fasilitator_id !== $fasilitator->id) {
            throw new StateConflictException('Pendampingan tidak aktif atau Anda bukan Fasilitator saat ini.');
        }
    }

    private function pastikanTenggat(string $tenggat): void
    {
        if ($tenggat < Waktu::today()->toDateString()) {
            throw ValidationException::withMessages(['tenggat' => 'Tenggat tidak boleh sebelum hari ini.']);
        }
    }
}
