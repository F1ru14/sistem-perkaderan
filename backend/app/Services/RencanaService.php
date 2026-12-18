<?php

namespace App\Services;

use App\Exceptions\StateConflictException;
use App\Models\Pendampingan;
use App\Models\RencanaPengembangan;
use App\Models\TujuanPengembangan;
use App\Models\TujuanRiwayat;
use App\Models\User;
use App\Support\Waktu;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RencanaService
{
    public function __construct(
        private NotifikasiService $notifikasi,
        private AnalitikService $analitik,
    ) {}

    public function tambahTujuan(Pendampingan $pendampingan, User $aktor, array $data): TujuanPengembangan
    {
        return DB::transaction(function () use ($pendampingan, $aktor, $data) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            $this->pastikanBolehSuntingDraf($p, $aktor);
            $rencana = $p->rencana()->lockForUpdate()->first();
            if (! $rencana) {
                $rencana = RencanaPengembangan::create(['pendampingan_id' => $p->id, 'status' => 'draf']);
            }
            if ($rencana->status !== 'draf') {
                throw new StateConflictException('Rencana sudah diterbitkan dan tidak dapat diubah.');
            }
            if ($rencana->tujuan()->count() >= 3) {
                throw ValidationException::withMessages(['judul' => 'Rencana harus memiliki 1–3 tujuan.']);
            }
            $this->pastikanTanggalValid($data['tanggal_target']);

            return TujuanPengembangan::create([
                'rencana_id' => $rencana->id,
                'judul' => $data['judul'],
                'indikator_keberhasilan' => $data['indikator_keberhasilan'],
                'tanggal_target' => $data['tanggal_target'],
                'status' => 'terbuka',
            ]);
        });
    }

    public function ubahTujuan(TujuanPengembangan $tujuan, User $aktor, array $data): TujuanPengembangan
    {
        return DB::transaction(function () use ($tujuan, $aktor, $data) {
            $t = TujuanPengembangan::whereKey($tujuan->id)->lockForUpdate()->firstOrFail();
            $t->load('rencana.pendampingan');
            $rencana = $t->rencana;
            $p = $rencana->pendampingan;

            if ($p->status !== 'aktif') {
                throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
            }

            if ($rencana->status === 'draf') {
                $this->pastikanBolehSuntingDraf($p, $aktor);
                if (isset($data['tanggal_target'])) {
                    $this->pastikanTanggalValid($data['tanggal_target']);
                }
                $t->update(array_intersect_key($data, array_flip(['judul', 'indikator_keberhasilan', 'tanggal_target'])));

                return $t->fresh();
            }

            if ($rencana->status !== 'aktif') {
                throw new StateConflictException('Rencana sudah selesai dan hanya dapat dibaca.');
            }
            if ($p->fasilitator_id !== $aktor->id) {
                throw ValidationException::withMessages(['alasan_perubahan' => 'Hanya Fasilitator yang dapat mengubah tujuan setelah rencana diterbitkan.']);
            }
            if (isset($data['judul']) && $data['judul'] !== $t->judul) {
                throw new StateConflictException('Judul tujuan terkunci setelah rencana diterbitkan.');
            }
            if (isset($data['indikator_keberhasilan']) && $data['indikator_keberhasilan'] !== $t->indikator_keberhasilan) {
                throw new StateConflictException('Indikator keberhasilan terkunci setelah rencana diterbitkan.');
            }

            if (isset($data['tanggal_target']) && $data['tanggal_target'] !== $t->tanggal_target->toDateString()) {
                $alasan = trim((string) ($data['alasan_perubahan'] ?? ''));
                if (mb_strlen($alasan) < 5 || mb_strlen($alasan) > 500) {
                    throw ValidationException::withMessages(['alasan_perubahan' => 'Alasan perubahan tanggal wajib diisi (5–500 karakter).']);
                }
                $this->pastikanTanggalValid($data['tanggal_target']);
                $lama = $t->tanggal_target->toDateString();
                $t->update(['tanggal_target' => $data['tanggal_target']]);
                TujuanRiwayat::create([
                    'tujuan_id' => $t->id,
                    'jenis' => 'tanggal',
                    'nilai_lama' => $lama,
                    'nilai_baru' => $data['tanggal_target'],
                    'alasan' => $alasan,
                    'aktor_id' => $aktor->id,
                ]);
            }

            return $t->fresh();
        });
    }

    public function ubahStatusTujuan(TujuanPengembangan $tujuan, User $aktor, string $status): TujuanPengembangan
    {
        if (! in_array($status, ['terbuka', 'tercapai', 'tidak_tercapai'], true)) {
            throw ValidationException::withMessages(['status' => 'Status tujuan tidak valid.']);
        }

        return DB::transaction(function () use ($tujuan, $aktor, $status) {
            $t = TujuanPengembangan::whereKey($tujuan->id)->lockForUpdate()->firstOrFail();
            $t->load('rencana.pendampingan');
            $p = $t->rencana->pendampingan;
            if ($p->status !== 'aktif' || $t->rencana->status !== 'aktif') {
                throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
            }
            if ($p->fasilitator_id !== $aktor->id) {
                throw ValidationException::withMessages(['status' => 'Hanya Fasilitator yang dapat mengubah status tujuan.']);
            }
            if ($t->status !== $status) {
                $lama = $t->status;
                $t->update(['status' => $status]);
                TujuanRiwayat::create([
                    'tujuan_id' => $t->id,
                    'jenis' => 'status',
                    'nilai_lama' => $lama,
                    'nilai_baru' => $status,
                    'aktor_id' => $aktor->id,
                ]);
            }

            return $t->fresh();
        });
    }

    public function hapusTujuan(TujuanPengembangan $tujuan, User $aktor): void
    {
        DB::transaction(function () use ($tujuan, $aktor) {
            $t = TujuanPengembangan::whereKey($tujuan->id)->lockForUpdate()->firstOrFail();
            $t->load('rencana.pendampingan');
            $this->pastikanBolehSuntingDraf($t->rencana->pendampingan, $aktor);
            if ($t->rencana->status !== 'draf') {
                throw ValidationException::withMessages(['tujuan' => 'Tujuan yang sudah diterbitkan tidak dapat dihapus.']);
            }
            $t->delete();
        });
    }

    public function terbitkan(RencanaPengembangan $rencana, User $fasilitator): RencanaPengembangan
    {
        return DB::transaction(function () use ($rencana, $fasilitator) {
            $r = RencanaPengembangan::whereKey($rencana->id)->lockForUpdate()->firstOrFail();
            $r->load('pendampingan.minat', 'tujuan');
            $p = $r->pendampingan;
            if ($p->status !== 'aktif' || $p->fasilitator_id !== $fasilitator->id) {
                throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
            }
            if ($r->status !== 'draf') {
                throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
            }

            $tujuan = $r->tujuan;
            if ($tujuan->count() < 1 || $tujuan->count() > 3) {
                throw ValidationException::withMessages(['tujuan' => 'Rencana harus memiliki 1–3 tujuan.']);
            }
            foreach ($tujuan as $t) {
                if (mb_strlen(trim($t->judul)) < 5 || mb_strlen(trim($t->judul)) > 120) {
                    throw ValidationException::withMessages(['tujuan' => 'Judul tujuan wajib diisi (5–120 karakter).']);
                }
                if (mb_strlen(trim($t->indikator_keberhasilan)) < 5 || mb_strlen(trim($t->indikator_keberhasilan)) > 300) {
                    throw ValidationException::withMessages(['tujuan' => 'Indikator keberhasilan wajib diisi (5–300 karakter).']);
                }
                $this->pastikanTanggalValid($t->tanggal_target->toDateString());
            }

            $r->update(['status' => 'aktif', 'published_at' => now()]);
            $this->notifikasi->kirim(
                $p->kader_id,
                'rencana_diterbitkan',
                'Rencana pengembangan diterbitkan',
                "Fasilitator menerbitkan rencana pengembangan minat {$p->minat->nama}.",
                'pendampingan',
                $p->id,
                "rencana_diterbitkan:{$r->id}",
            );
            $this->analitik->catat('rencana_diterbitkan', $fasilitator, [
                'id_minat' => $p->minat_id,
                'id_rumpun' => $p->minat->rumpun,
                'jumlah_hari_sejak_aktivasi' => $p->active_at ? max(0, Waktu::hariKalender($p->active_at)) : 0,
                'jumlah_tujuan' => $tujuan->count(),
            ]);

            return $r->fresh();
        });
    }

    private function pastikanBolehSuntingDraf(Pendampingan $p, User $aktor): void
    {
        if ($p->status !== 'aktif') {
            throw new StateConflictException('Pendampingan tidak aktif; rencana hanya dapat dibaca.');
        }
        if ($p->kader_id !== $aktor->id && $p->fasilitator_id !== $aktor->id) {
            throw ValidationException::withMessages(['tujuan' => 'Anda tidak berwenang menyunting rencana ini.']);
        }
        if ($p->rencana && $p->rencana->status !== 'draf') {
            throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
        }
    }

    private function pastikanTanggalValid(string $tanggal): void
    {
        if ($tanggal < Waktu::today()->toDateString()) {
            throw ValidationException::withMessages(['tanggal_target' => 'Tanggal target tidak boleh sebelum hari ini.']);
        }
    }
}
