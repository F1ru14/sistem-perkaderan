<?php

namespace App\Services;

use App\Exceptions\StateConflictException;
use App\Models\CatatanPertemuanMentor;
use App\Models\KaderProfile;
use App\Models\RefleksiRujukan;
use App\Models\RujukanMentor;
use App\Models\RujukanRiwayat;
use App\Models\SiklusMinat;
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
        private PencocokanService $pencocokan,
    ) {}

    public function buat(SiklusMinat $siklus, User $fasilitator, array $data): RujukanMentor
    {
        return $this->pencocokan->transaksiDenganKunci(function () use ($siklus, $fasilitator, $data) {
            $s = SiklusMinat::whereKey($siklus->id)->lockForUpdate()->firstOrFail();
            $s->load('pendampingan', 'minat', 'kader');
            $p = $s->pendampingan;
            if ($p->status !== 'aktif' || $p->fasilitator_id !== $fasilitator->id) {
                throw new StateConflictException('Pendampingan tidak aktif atau Anda bukan Fasilitator saat ini.');
            }
            if ($s->status !== 'aktif') {
                throw new StateConflictException('Siklus minat tidak aktif.');
            }
            $siap = KaderProfile::where('user_id', $p->kader_id)->value('siap_rujukan');
            if (! $siap) {
                throw new StateConflictException('Selesaikan 3 penugasan terlebih dahulu.', 'BELUM_SIAP_RUJUKAN');
            }

            $mentor = User::whereKey($data['mentor_id'])->lockForUpdate()->first();
            if (! $mentor || $mentor->role !== 'mentor' || ! $mentor->isActive()) {
                throw ValidationException::withMessages(['mentor_id' => 'Mentor tidak lagi memenuhi syarat.']);
            }
            $cakupan = DB::table('mentor_minat')
                ->join('minat', 'minat.id', '=', 'mentor_minat.minat_id')
                ->where('mentor_minat.mentor_id', $mentor->id)
                ->where('minat.rumpun', $s->minat->rumpun)
                ->exists();
            if (! $cakupan) {
                throw ValidationException::withMessages(['mentor_id' => 'Mentor tidak lagi memenuhi syarat.']);
            }
            $aktif = RujukanMentor::where('siklus_minat_id', $s->id)
                ->where('mentor_id', $mentor->id)
                ->whereIn('status', ['menunggu', 'diterima'])
                ->exists();
            if ($aktif) {
                throw new StateConflictException('Masih ada rujukan aktif untuk Mentor ini pada siklus minat tersebut.');
            }

            $rujukan = RujukanMentor::create([
                'siklus_minat_id' => $s->id,
                'mentor_id' => $mentor->id,
                'dibuat_oleh' => $fasilitator->id,
                'alasan_kebutuhan' => trim((string) $data['alasan_kebutuhan']),
                'catatan_untuk_mentor' => filled($data['catatan_untuk_mentor'] ?? null) ? trim((string) $data['catatan_untuk_mentor']) : null,
                'persetujuan_kader_at' => now(),
                'status' => 'menunggu',
            ]);
            RujukanRiwayat::create([
                'rujukan_id' => $rujukan->id,
                'jenis' => 'status',
                'status_asal' => null,
                'status_tujuan' => 'menunggu',
                'aktor_id' => $fasilitator->id,
            ]);

            $this->notifikasi->kirim(
                $mentor->id,
                'rujukan_baru',
                'Rujukan Mentor baru',
                "{$s->kader->name} dirujuk kepada Anda untuk minat {$s->minat->nama}.",
                'rujukan',
                $rujukan->id,
                "rujukan_baru:{$rujukan->id}",
            );
            $this->analitik->catat('rujukan_dibuat', $fasilitator, [
                'id_minat' => $s->minat_id,
                'id_mentor' => $mentor->id,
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
                'jenis' => 'status',
                'status_asal' => 'menunggu',
                'status_tujuan' => 'diterima',
                'aktor_id' => $mentor->id,
            ]);

            $r->load('siklusMinat.pendampingan', 'siklusMinat.kader', 'siklusMinat.minat');
            $s = $r->siklusMinat;
            $p = $s->pendampingan;
            if ($p->fasilitator_id) {
                $this->notifikasi->kirim($p->fasilitator_id, 'rujukan_diterima', 'Rujukan diterima Mentor', "Mentor menerima rujukan untuk {$s->kader->name} minat {$s->minat->nama}. Berikan kontak Mentor kepada kader di luar platform.", 'rujukan', $r->id, "rujukan_diterima_fas:{$r->id}");
            }
            $this->notifikasi->kirim($s->kader_id, 'rujukan_diterima', 'Rujukan diterima Mentor', "Mentor menerima rujukan untuk minat {$s->minat->nama}. Fasilitator akan memberikan kontak Mentor kepada Anda.", 'rujukan', $r->id, "rujukan_diterima_kader:{$r->id}");
            $this->analitik->catat('rujukan_direspons', $mentor, [
                'status_tujuan' => 'diterima',
                'jumlah_hari_sejak_rujukan' => max(0, Waktu::hariKalender($r->created_at)),
            ]);

            return $r->fresh();
        });
    }

    public function tolak(RujukanMentor $rujukan, User $mentor, string $alasan): RujukanMentor
    {
        $alasan = trim($alasan);
        if (mb_strlen($alasan) < 5 || mb_strlen($alasan) > 500) {
            throw ValidationException::withMessages(['alasan_penolakan' => 'Alasan penolakan wajib diisi (5–500 karakter).']);
        }

        return DB::transaction(function () use ($rujukan, $mentor, $alasan) {
            $r = $this->kunciMilikMentor($rujukan, $mentor, 'menunggu');
            $r->update(['status' => 'ditolak', 'alasan_penolakan' => $alasan, 'responded_at' => now()]);
            RujukanRiwayat::create([
                'rujukan_id' => $r->id,
                'jenis' => 'status',
                'status_asal' => 'menunggu',
                'status_tujuan' => 'ditolak',
                'aktor_id' => $mentor->id,
                'catatan' => $alasan,
            ]);

            $r->load('siklusMinat.pendampingan', 'siklusMinat.kader', 'siklusMinat.minat');
            $s = $r->siklusMinat;
            $p = $s->pendampingan;
            if ($p->fasilitator_id) {
                $this->notifikasi->kirim($p->fasilitator_id, 'rujukan_ditolak', 'Rujukan ditolak Mentor', "Mentor menolak rujukan untuk {$s->kader->name}. Alasan: {$alasan}", 'rujukan', $r->id, "rujukan_ditolak_fas:{$r->id}");
            }
            $this->notifikasi->kirim($s->kader_id, 'rujukan_ditolak', 'Rujukan ditolak Mentor', "Rujukan minat {$s->minat->nama} ditolak Mentor. Alasan: {$alasan}", 'rujukan', $r->id, "rujukan_ditolak_kader:{$r->id}");
            $this->analitik->catat('rujukan_direspons', $mentor, [
                'status_tujuan' => 'ditolak',
                'jumlah_hari_sejak_rujukan' => max(0, Waktu::hariKalender($r->created_at)),
            ]);

            return $r->fresh();
        });
    }

    public function tambahPertemuan(RujukanMentor $rujukan, User $mentor, array $data): CatatanPertemuanMentor
    {
        $this->validasiPertemuan($data);

        return DB::transaction(function () use ($rujukan, $mentor, $data) {
            $r = $this->kunciMilikMentor($rujukan, $mentor, 'diterima');
            $r->load('siklusMinat.pendampingan', 'siklusMinat.minat');
            $s = $r->siklusMinat;
            if ($s->pendampingan->status !== 'aktif' || $s->status !== 'aktif') {
                throw new StateConflictException('Siklus atau pendampingan tidak aktif.');
            }
            $catatan = CatatanPertemuanMentor::create([
                'rujukan_id' => $r->id,
                'tanggal_pertemuan' => $data['tanggal_pertemuan'],
                'catatan' => trim((string) $data['catatan']),
                'tanggal_pertemuan_berikutnya' => filled($data['tanggal_pertemuan_berikutnya'] ?? null) ? $data['tanggal_pertemuan_berikutnya'] : null,
            ]);
            RujukanRiwayat::create([
                'rujukan_id' => $r->id,
                'jenis' => 'pertemuan',
                'aktor_id' => $mentor->id,
                'catatan' => 'Catatan pertemuan ditambahkan',
            ]);

            $p = $s->pendampingan;
            $this->notifikasi->kirim($s->kader_id, 'pertemuan_baru', 'Catatan pertemuan baru', "Mentor menambahkan catatan pertemuan untuk minat {$s->minat->nama}.", 'rujukan', $r->id, "pertemuan_baru_kader:{$catatan->id}");
            if ($p->fasilitator_id) {
                $this->notifikasi->kirim($p->fasilitator_id, 'pertemuan_baru', 'Catatan pertemuan baru', "Mentor menambahkan catatan pertemuan untuk {$s->kader->name} minat {$s->minat->nama}.", 'rujukan', $r->id, "pertemuan_baru_fas:{$catatan->id}");
            }

            return $catatan;
        });
    }

    public function suntingPertemuan(CatatanPertemuanMentor $pertemuan, User $mentor, array $data): CatatanPertemuanMentor
    {
        $gabungan = array_merge([
            'tanggal_pertemuan' => $pertemuan->tanggal_pertemuan->toDateString(),
            'catatan' => $pertemuan->catatan,
            'tanggal_pertemuan_berikutnya' => $pertemuan->tanggal_pertemuan_berikutnya?->toDateString(),
        ], $data);
        $this->validasiPertemuan($gabungan);

        return DB::transaction(function () use ($pertemuan, $mentor, $gabungan) {
            $c = CatatanPertemuanMentor::whereKey($pertemuan->id)->lockForUpdate()->firstOrFail();
            $r = RujukanMentor::whereKey($c->rujukan_id)->lockForUpdate()->firstOrFail();
            if ($r->mentor_id !== $mentor->id) {
                abort(403, 'Anda tidak berwenang mengakses halaman ini.');
            }
            $r->load('siklusMinat.pendampingan');
            $s = $r->siklusMinat;
            if ($r->status !== 'diterima' || $s->pendampingan->status !== 'aktif' || $s->status !== 'aktif') {
                throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
            }
            $lama = $c->only(['tanggal_pertemuan', 'catatan', 'tanggal_pertemuan_berikutnya']);
            $c->update([
                'tanggal_pertemuan' => $gabungan['tanggal_pertemuan'],
                'catatan' => trim((string) $gabungan['catatan']),
                'tanggal_pertemuan_berikutnya' => filled($gabungan['tanggal_pertemuan_berikutnya'] ?? null) ? $gabungan['tanggal_pertemuan_berikutnya'] : null,
                'disunting_pada' => now(),
            ]);
            RujukanRiwayat::create([
                'rujukan_id' => $r->id,
                'jenis' => 'pertemuan',
                'aktor_id' => $mentor->id,
                'catatan' => 'Catatan pertemuan disunting: '.json_encode($lama, JSON_UNESCAPED_UNICODE),
            ]);

            return $c->fresh();
        });
    }

    public function selesai(RujukanMentor $rujukan, User $mentor, string $catatanHasil): RujukanMentor
    {
        $catatanHasil = trim($catatanHasil);
        if (mb_strlen($catatanHasil) < 5 || mb_strlen($catatanHasil) > 1000) {
            throw ValidationException::withMessages(['catatan_hasil' => 'Catatan hasil wajib diisi (5–1000 karakter).']);
        }

        return DB::transaction(function () use ($rujukan, $mentor, $catatanHasil) {
            $r = $this->kunciMilikMentor($rujukan, $mentor, 'diterima');
            if (! CatatanPertemuanMentor::where('rujukan_id', $r->id)->exists()) {
                throw ValidationException::withMessages(['catatan_pertemuan' => 'Tambahkan minimal satu catatan pertemuan sebelum menutup rujukan.']);
            }
            $r->update(['status' => 'selesai', 'catatan_hasil' => $catatanHasil, 'completed_at' => now()]);
            RujukanRiwayat::create([
                'rujukan_id' => $r->id,
                'jenis' => 'hasil',
                'status_asal' => 'diterima',
                'status_tujuan' => 'selesai',
                'aktor_id' => $mentor->id,
                'catatan' => $catatanHasil,
            ]);

            $r->load('siklusMinat.pendampingan', 'siklusMinat.kader', 'siklusMinat.minat');
            $s = $r->siklusMinat;
            $p = $s->pendampingan;
            if ($p->fasilitator_id) {
                $this->notifikasi->kirim($p->fasilitator_id, 'rujukan_selesai', 'Rujukan selesai', "Rujukan untuk {$s->kader->name} minat {$s->minat->nama} telah selesai dengan catatan hasil.", 'rujukan', $r->id, "rujukan_selesai_fas:{$r->id}");
            }
            $this->notifikasi->kirim($s->kader_id, 'rujukan_selesai', 'Rujukan selesai', "Rujukan minat {$s->minat->nama} telah selesai. Catatan hasil tersedia di detail rujukan.", 'rujukan', $r->id, "rujukan_selesai_kader:{$r->id}");
            $this->analitik->catat('rujukan_ditutup', $mentor, [
                'status_tujuan' => 'selesai',
                'id_minat' => $s->minat_id,
            ]);

            return $r->fresh();
        });
    }

    public function batal(RujukanMentor $rujukan, User $fasilitator, string $alasan): RujukanMentor
    {
        $alasan = trim($alasan);
        if (mb_strlen($alasan) < 5 || mb_strlen($alasan) > 500) {
            throw ValidationException::withMessages(['alasan_pembatalan' => 'Alasan pembatalan wajib diisi (5–500 karakter).']);
        }

        return DB::transaction(function () use ($rujukan, $fasilitator, $alasan) {
            $r = RujukanMentor::whereKey($rujukan->id)->lockForUpdate()->firstOrFail();
            $r->load('siklusMinat.pendampingan', 'siklusMinat.kader', 'siklusMinat.minat');
            $s = $r->siklusMinat;
            $p = $s->pendampingan;
            if ($p->fasilitator_id !== $fasilitator->id) {
                abort(403, 'Anda tidak berwenang mengakses halaman ini.');
            }
            if (! in_array($r->status, ['menunggu', 'diterima'], true)) {
                throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
            }
            $asal = $r->status;
            $r->update(['status' => 'dibatalkan', 'alasan_pembatalan' => $alasan, 'cancelled_at' => now()]);
            RujukanRiwayat::create([
                'rujukan_id' => $r->id,
                'jenis' => 'status',
                'status_asal' => $asal,
                'status_tujuan' => 'dibatalkan',
                'aktor_id' => $fasilitator->id,
                'catatan' => $alasan,
            ]);

            $this->notifikasi->kirim($fasilitator->id, 'rujukan_dibatalkan', 'Rujukan dibatalkan', "Rujukan untuk {$s->kader->name} minat {$s->minat->nama} dibatalkan. Alasan: {$alasan}", 'rujukan', $r->id, "rujukan_batal_fas:{$r->id}");
            $this->notifikasi->kirim($r->mentor_id, 'rujukan_dibatalkan', 'Rujukan dibatalkan', "Rujukan untuk {$s->kader->name} minat {$s->minat->nama} dibatalkan Fasilitator. Alasan: {$alasan}", 'rujukan', $r->id, "rujukan_batal_mentor:{$r->id}");
            $this->notifikasi->kirim($s->kader_id, 'rujukan_dibatalkan', 'Rujukan dibatalkan', "Rujukan minat {$s->minat->nama} dibatalkan. Alasan: {$alasan}", 'rujukan', $r->id, "rujukan_batal_kader:{$r->id}");
            $this->analitik->catat('rujukan_ditutup', $fasilitator, [
                'status_tujuan' => 'dibatalkan',
                'id_minat' => $s->minat_id,
            ]);

            return $r->fresh();
        });
    }

    public function batalSistemSiklus(SiklusMinat $siklus, string $alasan): void
    {
        $siklus->loadMissing('pendampingan', 'minat');
        $daftar = RujukanMentor::where('siklus_minat_id', $siklus->id)
            ->whereIn('status', ['menunggu', 'diterima'])
            ->get();

        foreach ($daftar as $r) {
            $asal = $r->status;
            $r->update(['status' => 'dibatalkan', 'alasan_pembatalan' => $alasan, 'cancelled_at' => now()]);
            RujukanRiwayat::create([
                'rujukan_id' => $r->id,
                'jenis' => 'status',
                'status_asal' => $asal,
                'status_tujuan' => 'dibatalkan',
                'aktor_id' => null,
                'catatan' => $alasan,
            ]);

            $p = $siklus->pendampingan;
            if ($p->fasilitator_id) {
                $this->notifikasi->kirim($p->fasilitator_id, 'rujukan_dibatalkan', 'Rujukan dibatalkan sistem', "Rujukan minat {$siklus->minat->nama} dibatalkan sistem: {$alasan}.", 'rujukan', $r->id, "rujukan_batal_sistem_fas:{$r->id}");
            }
            $this->notifikasi->kirim($r->mentor_id, 'rujukan_dibatalkan', 'Rujukan dibatalkan sistem', "Rujukan minat {$siklus->minat->nama} dibatalkan sistem: {$alasan}.", 'rujukan', $r->id, "rujukan_batal_sistem_mentor:{$r->id}");
            $this->notifikasi->kirim($siklus->kader_id, 'rujukan_dibatalkan', 'Rujukan dibatalkan sistem', "Rujukan minat {$siklus->minat->nama} dibatalkan sistem: {$alasan}.", 'rujukan', $r->id, "rujukan_batal_sistem_kader:{$r->id}");
            $this->analitik->catat('rujukan_ditutup', null, [
                'status_tujuan' => 'dibatalkan',
                'id_minat' => $siklus->minat_id,
            ]);
        }
    }

    /**
     * @param  array<int, array{tindakan: string, tenggat: string}>  $rencanaAksi
     */
    public function refleksiKader(RujukanMentor $rujukan, User $kader, string $isi, array $rencanaAksi): RefleksiRujukan
    {
        $isi = trim($isi);
        if (mb_strlen($isi) < 5 || mb_strlen($isi) > 500) {
            throw ValidationException::withMessages(['isi' => 'Refleksi wajib diisi (5–500 karakter).']);
        }
        $this->validasiRencanaAksi($rencanaAksi);

        return DB::transaction(function () use ($rujukan, $kader, $isi, $rencanaAksi) {
            $r = RujukanMentor::whereKey($rujukan->id)->lockForUpdate()->firstOrFail();
            $r->load('siklusMinat.pendampingan', 'siklusMinat.minat');
            $s = $r->siklusMinat;
            $p = $s->pendampingan;
            if ($p->kader_id !== $kader->id) {
                abort(403, 'Anda tidak berwenang mengakses halaman ini.');
            }
            if ($r->status !== 'selesai') {
                throw new StateConflictException('Refleksi dapat diisi setelah rujukan selesai.', 'REFERRAL_NOT_DONE');
            }
            if ($s->status !== 'aktif' || $p->status !== 'aktif') {
                throw new StateConflictException('Siklus atau pendampingan tidak aktif; refleksi hanya dapat dibaca.');
            }

            $bersih = array_map(fn ($item) => [
                'tindakan' => trim((string) $item['tindakan']),
                'tenggat' => (string) $item['tenggat'],
            ], $rencanaAksi);
            $refleksi = RefleksiRujukan::updateOrCreate(
                ['rujukan_id' => $r->id],
                ['kader_id' => $kader->id, 'isi' => $isi, 'rencana_aksi' => $bersih],
            );

            if ($p->fasilitator_id) {
                $this->notifikasi->kirim(
                    $p->fasilitator_id,
                    'refleksi_kader',
                    'Refleksi dan rencana aksi dikirim',
                    "{$kader->name} mengirim refleksi dan rencana aksi untuk minat {$s->minat->nama}.",
                    'rujukan',
                    $r->id,
                    'refleksi_kader:'.$r->id.':'.md5(json_encode($bersih).$isi),
                );
            }

            return $refleksi->fresh();
        });
    }

    private function kunciMilikMentor(RujukanMentor $rujukan, User $mentor, string $status): RujukanMentor
    {
        $r = RujukanMentor::whereKey($rujukan->id)->lockForUpdate()->firstOrFail();
        if ($r->mentor_id !== $mentor->id) {
            abort(403, 'Anda tidak berwenang mengakses halaman ini.');
        }
        if ($r->status !== $status) {
            throw new StateConflictException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
        }

        return $r;
    }

    private function validasiPertemuan(array $data): void
    {
        if (($data['tanggal_pertemuan'] ?? '') > Waktu::today()->toDateString()) {
            throw ValidationException::withMessages(['tanggal_pertemuan' => 'Tanggal pertemuan tidak boleh di masa depan.']);
        }
        $catatan = trim((string) ($data['catatan'] ?? ''));
        if (mb_strlen($catatan) < 5 || mb_strlen($catatan) > 1000) {
            throw ValidationException::withMessages(['catatan' => 'Catatan pertemuan wajib diisi (5–1000 karakter).']);
        }
        $berikutnya = $data['tanggal_pertemuan_berikutnya'] ?? null;
        if (filled($berikutnya) && $berikutnya <= Waktu::today()->toDateString()) {
            throw ValidationException::withMessages(['tanggal_pertemuan_berikutnya' => 'Tanggal pertemuan berikutnya harus di masa depan.']);
        }
    }

    private function validasiRencanaAksi(array $rencanaAksi): void
    {
        if (count($rencanaAksi) < 1 || count($rencanaAksi) > 3) {
            throw ValidationException::withMessages(['rencana_aksi' => 'Isi 1–3 langkah rencana aksi; tenggat tidak boleh sebelum hari ini.']);
        }
        foreach ($rencanaAksi as $item) {
            $tindakan = trim((string) ($item['tindakan'] ?? ''));
            $tenggat = (string) ($item['tenggat'] ?? '');
            $validTanggal = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tenggat) === 1 && $tenggat >= Waktu::today()->toDateString();
            if (mb_strlen($tindakan) < 5 || mb_strlen($tindakan) > 200 || ! $validTanggal) {
                throw ValidationException::withMessages(['rencana_aksi' => 'Isi 1–3 langkah rencana aksi; tenggat tidak boleh sebelum hari ini.']);
            }
        }
    }
}
