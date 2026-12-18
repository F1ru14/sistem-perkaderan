<?php

namespace App\Services;

use App\Exceptions\StateConflictException;
use App\Models\Pendampingan;
use App\Models\RefleksiRujukan;
use App\Models\RujukanMentor;
use App\Models\RujukanRiwayat;
use App\Models\User;
use App\Support\Waktu;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RujukanService
{
    public function __construct(
        private NotifikasiService $notifikasi,
        private AuditService $audit,
        private AnalitikService $analitik,
    ) {}

    public function buat(Pendampingan $pendampingan, User $fasilitator, array $data): RujukanMentor
    {
        return DB::transaction(function () use ($pendampingan, $fasilitator, $data) {
            $p = Pendampingan::whereKey($pendampingan->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'aktif' || $p->fasilitator_id !== $fasilitator->id) {
                throw new StateConflictException('Pendampingan tidak aktif atau Anda bukan Fasilitator saat ini.');
            }
            $p->load('minat');

            $mentor = User::whereKey($data['mentor_id'])->lockForUpdate()->first();
            if (! $mentor || $mentor->role !== 'mentor' || ! $mentor->isActive()) {
                throw ValidationException::withMessages(['mentor_id' => 'Mentor tidak lagi memenuhi syarat.']);
            }
            $cakupan = DB::table('mentor_minat')->where('mentor_id', $mentor->id)->where('minat_id', $p->minat_id)->exists();
            if (! $cakupan) {
                throw ValidationException::withMessages(['mentor_id' => 'Mentor tidak lagi memenuhi syarat.']);
            }

            if (! empty($data['tujuan_id'])) {
                $milik = $p->rencana && $p->rencana->tujuan()->whereKey($data['tujuan_id'])->exists();
                if (! $milik) {
                    throw ValidationException::withMessages(['tujuan_id' => 'Tujuan terkait tidak ditemukan pada pendampingan ini.']);
                }
            }

            $aktif = RujukanMentor::where('pendampingan_id', $p->id)
                ->where('mentor_id', $mentor->id)
                ->whereIn('status', ['menunggu', 'diterima'])
                ->exists();
            if ($aktif) {
                throw new StateConflictException('Masih ada rujukan aktif untuk Mentor ini pada pendampingan tersebut.');
            }

            $rujukan = RujukanMentor::create([
                'pendampingan_id' => $p->id,
                'mentor_id' => $mentor->id,
                'dibuat_oleh' => $fasilitator->id,
                'tujuan_id' => $data['tujuan_id'] ?? null,
                'alasan_kebutuhan' => $data['alasan_kebutuhan'],
                'catatan_untuk_mentor' => $data['catatan_untuk_mentor'] ?? null,
                'persetujuan_kader_at' => now(),
                'status' => 'menunggu',
            ]);
            RujukanRiwayat::create([
                'rujukan_id' => $rujukan->id,
                'status_asal' => null,
                'status_tujuan' => 'menunggu',
                'aktor_id' => $fasilitator->id,
            ]);

            $this->notifikasi->kirim(
                $mentor->id,
                'rujukan_baru',
                'Rujukan Mentor baru',
                "{$p->kader->name} dirujuk kepada Anda untuk minat {$p->minat->nama}.",
                'rujukan',
                $rujukan->id,
                "rujukan_baru:{$rujukan->id}",
            );
            $this->analitik->catat('rujukan_dibuat', $fasilitator, [
                'id_minat' => $p->minat_id,
                'id_mentor' => $mentor->id,
                'tertaut_tujuan' => (bool) ($data['tujuan_id'] ?? null),
            ]);

            return $rujukan;
        });
    }

    public function terima(RujukanMentor $rujukan, User $mentor): RujukanMentor
    {
        return DB::transaction(function () use ($rujukan, $mentor) {
            $r = $this->kunciMilikMentor($rujukan, $mentor, 'menunggu');
            $r->update(['status' => 'diterima', 'responded_at' => now()]);
            RujukanRiwayat::create([
                'rujukan_id' => $r->id,
                'status_asal' => 'menunggu',
                'status_tujuan' => 'diterima',
                'aktor_id' => $mentor->id,
            ]);

            $r->load('pendampingan.minat', 'pendampingan.kader');
            $p = $r->pendampingan;
            $this->notifikasi->kirim($p->fasilitator_id, 'rujukan_diterima', 'Rujukan diterima Mentor', "Mentor menerima rujukan untuk {$p->kader->name} minat {$p->minat->nama}. Berikan kontak Mentor kepada kader di luar platform.", 'rujukan', $r->id, "rujukan_diterima_fas:{$r->id}");
            $this->notifikasi->kirim($p->kader_id, 'rujukan_diterima', 'Rujukan diterima Mentor', "Mentor menerima rujukan untuk minat {$p->minat->nama}. Fasilitator akan memberikan kontak Mentor kepada Anda.", 'rujukan', $r->id, "rujukan_diterima_kader:{$r->id}");
            $this->analitik->catat('rujukan_direspons', $mentor, [
                'status_tujuan' => 'diterima',
                'jumlah_hari_sejak_rujukan' => max(0, Waktu::hariKalender($r->created_at)),
            ]);

            return $r->fresh();
        });
    }

    public function tolak(RujukanMentor $rujukan, User $mentor, string $alasan): RujukanMentor
    {
        if (mb_strlen(trim($alasan)) < 5 || mb_strlen(trim($alasan)) > 500) {
            throw ValidationException::withMessages(['alasan_penolakan' => 'Alasan penolakan wajib diisi (5–500 karakter).']);
        }

        return DB::transaction(function () use ($rujukan, $mentor, $alasan) {
            $r = $this->kunciMilikMentor($rujukan, $mentor, 'menunggu');
            $r->update(['status' => 'ditolak', 'alasan_penolakan' => $alasan, 'responded_at' => now()]);
            RujukanRiwayat::create([
                'rujukan_id' => $r->id,
                'status_asal' => 'menunggu',
                'status_tujuan' => 'ditolak',
                'aktor_id' => $mentor->id,
                'catatan' => $alasan,
            ]);

            $r->load('pendampingan.minat', 'pendampingan.kader');
            $p = $r->pendampingan;
            $this->notifikasi->kirim($p->fasilitator_id, 'rujukan_ditolak', 'Rujukan ditolak Mentor', "Mentor menolak rujukan untuk {$p->kader->name}. Alasan: {$alasan}", 'rujukan', $r->id, "rujukan_ditolak_fas:{$r->id}");
            $this->notifikasi->kirim($p->kader_id, 'rujukan_ditolak', 'Rujukan ditolak Mentor', "Rujukan minat {$p->minat->nama} ditolak Mentor. Alasan: {$alasan}", 'rujukan', $r->id, "rujukan_ditolak_kader:{$r->id}");
            $this->analitik->catat('rujukan_direspons', $mentor, [
                'status_tujuan' => 'ditolak',
                'jumlah_hari_sejak_rujukan' => max(0, Waktu::hariKalender($r->created_at)),
            ]);

            return $r->fresh();
        });
    }

    public function catatPendampingan(RujukanMentor $rujukan, User $mentor, ?string $catatan): RujukanMentor
    {
        if ($catatan !== null && mb_strlen($catatan) > 1000) {
            throw ValidationException::withMessages(['catatan_pendampingan' => 'Catatan pendampingan maksimal 1000 karakter.']);
        }

        return DB::transaction(function () use ($rujukan, $mentor, $catatan) {
            $r = $this->kunciMilikMentor($rujukan, $mentor, 'diterima');
            $r->update(['catatan_pendampingan' => $catatan]);

            return $r->fresh();
        });
    }

    public function selesai(RujukanMentor $rujukan, User $mentor, string $catatanHasil): RujukanMentor
    {
        if (mb_strlen(trim($catatanHasil)) < 5 || mb_strlen(trim($catatanHasil)) > 1000) {
            throw ValidationException::withMessages(['catatan_hasil' => 'Catatan hasil wajib diisi (5–1000 karakter).']);
        }

        return DB::transaction(function () use ($rujukan, $mentor, $catatanHasil) {
            $r = $this->kunciMilikMentor($rujukan, $mentor, 'diterima');
            $r->update(['status' => 'selesai', 'catatan_hasil' => $catatanHasil, 'completed_at' => now()]);
            RujukanRiwayat::create([
                'rujukan_id' => $r->id,
                'status_asal' => 'diterima',
                'status_tujuan' => 'selesai',
                'aktor_id' => $mentor->id,
                'catatan' => $catatanHasil,
            ]);

            $r->load('pendampingan.minat', 'pendampingan.kader');
            $p = $r->pendampingan;
            $this->notifikasi->kirim($p->fasilitator_id, 'rujukan_selesai', 'Rujukan selesai', "Rujukan untuk {$p->kader->name} minat {$p->minat->nama} telah selesai dengan catatan hasil.", 'rujukan', $r->id, "rujukan_selesai_fas:{$r->id}");
            $this->notifikasi->kirim($p->kader_id, 'rujukan_selesai', 'Rujukan selesai', "Rujukan minat {$p->minat->nama} telah selesai. Catatan hasil tersedia di detail rujukan.", 'rujukan', $r->id, "rujukan_selesai_kader:{$r->id}");
            $this->analitik->catat('rujukan_ditutup', $mentor, [
                'status_tujuan' => 'selesai',
                'id_minat' => $p->minat_id,
            ]);

            return $r->fresh();
        });
    }

    public function batal(RujukanMentor $rujukan, User $fasilitator, string $alasan): RujukanMentor
    {
        if (mb_strlen(trim($alasan)) < 5 || mb_strlen(trim($alasan)) > 500) {
            throw ValidationException::withMessages(['alasan_pembatalan' => 'Alasan pembatalan wajib diisi (5–500 karakter).']);
        }

        return DB::transaction(function () use ($rujukan, $fasilitator, $alasan) {
            $r = RujukanMentor::whereKey($rujukan->id)->lockForUpdate()->firstOrFail();
            $r->load('pendampingan.minat', 'pendampingan.kader');
            $p = $r->pendampingan;
            if ($p->fasilitator_id !== $fasilitator->id) {
                abort(403);
            }
            if (! in_array($r->status, ['menunggu', 'diterima'], true)) {
                throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
            }
            $asal = $r->status;
            $r->update(['status' => 'dibatalkan', 'alasan_pembatalan' => $alasan, 'cancelled_at' => now()]);
            RujukanRiwayat::create([
                'rujukan_id' => $r->id,
                'status_asal' => $asal,
                'status_tujuan' => 'dibatalkan',
                'aktor_id' => $fasilitator->id,
                'catatan' => $alasan,
            ]);

            $this->notifikasi->kirim($fasilitator->id, 'rujukan_dibatalkan', 'Rujukan dibatalkan', "Rujukan untuk {$p->kader->name} minat {$p->minat->nama} dibatalkan. Alasan: {$alasan}", 'rujukan', $r->id, "rujukan_batal_fas:{$r->id}");
            $this->notifikasi->kirim($r->mentor_id, 'rujukan_dibatalkan', 'Rujukan dibatalkan', "Rujukan untuk {$p->kader->name} minat {$p->minat->nama} dibatalkan Fasilitator. Alasan: {$alasan}", 'rujukan', $r->id, "rujukan_batal_mentor:{$r->id}");
            $this->notifikasi->kirim($p->kader_id, 'rujukan_dibatalkan', 'Rujukan dibatalkan', "Rujukan minat {$p->minat->nama} dibatalkan. Alasan: {$alasan}", 'rujukan', $r->id, "rujukan_batal_kader:{$r->id}");
            $this->analitik->catat('rujukan_ditutup', $fasilitator, [
                'status_tujuan' => 'dibatalkan',
                'id_minat' => $p->minat_id,
            ]);

            return $r->fresh();
        });
    }

    public function batalSistem(Pendampingan $pendampingan, string $alasan = 'pendampingan ditutup'): void
    {
        $daftar = RujukanMentor::where('pendampingan_id', $pendampingan->id)
            ->whereIn('status', ['menunggu', 'diterima'])
            ->get();

        foreach ($daftar as $r) {
            $asal = $r->status;
            $r->update(['status' => 'dibatalkan', 'alasan_pembatalan' => $alasan, 'cancelled_at' => now()]);
            RujukanRiwayat::create([
                'rujukan_id' => $r->id,
                'status_asal' => $asal,
                'status_tujuan' => 'dibatalkan',
                'aktor_id' => null,
                'catatan' => $alasan,
            ]);

            $p = $pendampingan;
            $p->loadMissing('minat');
            if ($p->fasilitator_id) {
                $this->notifikasi->kirim($p->fasilitator_id, 'rujukan_dibatalkan', 'Rujukan dibatalkan sistem', "Rujukan minat {$p->minat->nama} dibatalkan karena pendampingan ditutup.", 'rujukan', $r->id, "rujukan_batal_sistem_fas:{$r->id}");
            }
            $this->notifikasi->kirim($r->mentor_id, 'rujukan_dibatalkan', 'Rujukan dibatalkan sistem', "Rujukan minat {$p->minat->nama} dibatalkan karena pendampingan ditutup.", 'rujukan', $r->id, "rujukan_batal_sistem_mentor:{$r->id}");
            $this->notifikasi->kirim($p->kader_id, 'rujukan_dibatalkan', 'Rujukan dibatalkan sistem', "Rujukan minat {$p->minat->nama} dibatalkan karena pendampingan ditutup.", 'rujukan', $r->id, "rujukan_batal_sistem_kader:{$r->id}");
            $this->analitik->catat('rujukan_ditutup', null, [
                'status_tujuan' => 'dibatalkan',
                'id_minat' => $p->minat_id,
            ]);
        }
    }

    public function refleksiKader(RujukanMentor $rujukan, User $kader, string $isi): RefleksiRujukan
    {
        if (mb_strlen($isi) > 500) {
            throw ValidationException::withMessages(['isi' => 'Refleksi hasil maksimal 500 karakter.']);
        }

        return DB::transaction(function () use ($rujukan, $kader, $isi) {
            $r = RujukanMentor::whereKey($rujukan->id)->lockForUpdate()->firstOrFail();
            $r->load('pendampingan');
            if ($r->pendampingan->kader_id !== $kader->id) {
                abort(403);
            }

            return RefleksiRujukan::updateOrCreate(
                ['rujukan_id' => $r->id],
                ['kader_id' => $kader->id, 'isi' => $isi],
            );
        });
    }

    private function kunciMilikMentor(RujukanMentor $rujukan, User $mentor, string $status): RujukanMentor
    {
        $r = RujukanMentor::whereKey($rujukan->id)->lockForUpdate()->firstOrFail();
        if ($r->mentor_id !== $mentor->id) {
            abort(403);
        }
        if ($r->status !== $status) {
            throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
        }

        return $r;
    }
}
