<?php

namespace App\Services;

use App\Models\Pendampingan;
use App\Models\PenugasanKader;
use App\Models\RujukanMentor;
use App\Models\SiklusMinat;
use App\Models\User;
use App\Support\Waktu;
use Illuminate\Support\Collection;

class PemeliharaanService
{
    public function __construct(private NotifikasiService $notifikasi) {}

    /**
     * @return array<string, Collection>
     */
    public function daftarAmbang(): array
    {
        $permintaanMenunggu = Pendampingan::with(['kader', 'kaderMinat.minat'])
            ->where('status', 'menunggu')
            ->get()
            ->filter(fn (Pendampingan $p) => Waktu::hariKalender($p->created_at) > 3)
            ->values();

        $belumTerhubung = Pendampingan::with(['kader', 'kaderMinat.minat'])
            ->where('status', 'belum_terhubung')
            ->get()
            ->filter(fn (Pendampingan $p) => Waktu::hariKalender($p->created_at) > 7)
            ->values();

        $penugasanBelumLengkap = Pendampingan::with(['kader', 'kaderMinat.minat', 'fasilitator', 'penugasan'])
            ->where('status', 'aktif')
            ->whereNotNull('active_at')
            ->get()
            ->filter(fn (Pendampingan $p) => $p->penugasan->count() < 3 && Waktu::hariKalender($p->active_at) > 14)
            ->values();

        $penugasanLewatTenggat = PenugasanKader::with(['pendampingan.kader', 'pendampingan.kaderMinat.minat'])
            ->where('status', '!=', 'diterima')
            ->get()
            ->filter(fn (PenugasanKader $t) => $t->lewatTenggat())
            ->values();

        $penugasanDikumpulkan = PenugasanKader::with(['pendampingan.kader', 'pendampingan.kaderMinat.minat'])
            ->where('status', 'dikumpulkan')
            ->get()
            ->values();

        $tanpaSesi = Pendampingan::with(['kader', 'kaderMinat.minat', 'fasilitator', 'catatanSesi'])
            ->where('status', 'aktif')
            ->whereNotNull('active_at')
            ->get()
            ->filter(function (Pendampingan $p) {
                $terakhir = $p->catatanSesi->max('tanggal_sesi');

                return Waktu::hariKalender($terakhir ?? $p->active_at) > 30;
            })
            ->values();

        $asesmenAwalTerlambat = SiklusMinat::with(['pendampingan.kader', 'pendampingan.fasilitator', 'kader', 'minat', 'asesmen'])
            ->where('status', 'aktif')
            ->get()
            ->filter(fn (SiklusMinat $s) => $s->active_at && ! $s->asesmen->contains('jenis', 'awal') && Waktu::hariKalender($s->active_at) > 7)
            ->values();

        $asesmenAkhirTerlambat = SiklusMinat::with(['pendampingan.kader', 'pendampingan.fasilitator', 'kader', 'minat', 'asesmen'])
            ->where('status', 'aktif')
            ->whereNotNull('review_opened_at')
            ->get()
            ->filter(fn (SiklusMinat $s) => ! $s->asesmen->contains('jenis', 'akhir') && Waktu::hariKalender($s->review_opened_at) > 14)
            ->values();

        $rujukanMenunggu = RujukanMentor::with(['siklusMinat.kader', 'siklusMinat.minat', 'siklusMinat.pendampingan', 'mentor'])
            ->where('status', 'menunggu')
            ->get()
            ->filter(fn (RujukanMentor $r) => Waktu::hariKerja($r->created_at) > 3)
            ->values();

        $rujukanSelesaiBelumRefleksi = RujukanMentor::with(['siklusMinat.pendampingan', 'siklusMinat.kader', 'siklusMinat.minat', 'refleksi'])
            ->where('status', 'selesai')
            ->whereHas('siklusMinat', fn ($q) => $q->where('status', 'aktif'))
            ->get()
            ->filter(fn (RujukanMentor $r) => ! $r->refleksi || empty($r->refleksi->rencana_aksi))
            ->values();

        $hariIni = Waktu::today();
        $akunDorman = User::where('status', 'aktif')
            ->get()
            ->filter(function (User $u) use ($hariIni) {
                $acuan = Waktu::wib($u->last_login_at ?? $u->created_at);

                return $acuan->copy()->addMonths(6)->lte($hariIni);
            })
            ->values();

        return [
            'permintaan_menunggu' => $permintaanMenunggu,
            'permintaan_belum_terhubung' => $belumTerhubung,
            'penugasan_belum_lengkap' => $penugasanBelumLengkap,
            'penugasan_lewat_tenggat' => $penugasanLewatTenggat,
            'penugasan_dikumpulkan' => $penugasanDikumpulkan,
            'tanpa_sesi' => $tanpaSesi,
            'asesmen_awal_terlambat' => $asesmenAwalTerlambat,
            'asesmen_akhir_terlambat' => $asesmenAkhirTerlambat,
            'rujukan_menunggu' => $rujukanMenunggu,
            'rujukan_selesai_belum_refleksi' => $rujukanSelesaiBelumRefleksi,
            'akun_dorman' => $akunDorman,
        ];
    }

    /** @return array<string, int> */
    public function jalankan(): array
    {
        $daftar = $this->daftarAmbang();
        $jumlah = [];

        foreach ($daftar['permintaan_menunggu'] as $p) {
            $nama = $p->kaderMinat->pluck('minat.nama')->filter()->join(', ');
            $this->notifikasi->keAdmin(
                'ambang_permintaan_menunggu',
                'Permintaan menunggu >3 hari',
                "Permintaan {$p->kader->name} untuk minat {$nama} belum direspons lebih dari 3 hari.",
                'pendampingan',
                $p->id,
                "ambang_permintaan_menunggu:{$p->id}:{$p->created_at->timestamp}",
            );
            $jumlah['permintaan_menunggu'] = ($jumlah['permintaan_menunggu'] ?? 0) + 1;
        }

        foreach ($daftar['permintaan_belum_terhubung'] as $p) {
            $nama = $p->kaderMinat->pluck('minat.nama')->filter()->join(', ');
            $this->notifikasi->keAdmin(
                'ambang_belum_terhubung',
                'Permintaan belum terhubung >7 hari',
                "Permintaan {$p->kader->name} untuk minat {$nama} belum memiliki Fasilitator lebih dari 7 hari.",
                'pendampingan',
                $p->id,
                "ambang_belum_terhubung:{$p->id}:{$p->created_at->timestamp}",
            );
            $jumlah['permintaan_belum_terhubung'] = ($jumlah['permintaan_belum_terhubung'] ?? 0) + 1;
        }

        foreach ($daftar['penugasan_belum_lengkap'] as $p) {
            $nama = $p->kaderMinat->pluck('minat.nama')->filter()->join(', ');
            $this->notifikasi->keAdmin(
                'ambang_penugasan_belum_lengkap',
                '3 penugasan belum lengkap >14 hari',
                "Pendampingan {$p->kader->name} minat {$nama} belum memiliki 3 penugasan lebih dari 14 hari.",
                'pendampingan',
                $p->id,
                "ambang_penugasan_belum_lengkap:{$p->id}:{$p->active_at->timestamp}",
            );
            $jumlah['penugasan_belum_lengkap'] = ($jumlah['penugasan_belum_lengkap'] ?? 0) + 1;
        }

        foreach ($daftar['penugasan_lewat_tenggat'] as $t) {
            $this->notifikasi->keAdmin(
                'ambang_penugasan_lewat_tenggat',
                'Penugasan lewat tenggat',
                "Penugasan {$t->pendampingan->kader->name}: {$t->judul} lewat tenggat.",
                'pendampingan',
                $t->pendampingan_id,
                "ambang_penugasan_lewat_tenggat:{$t->id}:{$t->tenggat->toDateString()}",
            );
            $jumlah['penugasan_lewat_tenggat'] = ($jumlah['penugasan_lewat_tenggat'] ?? 0) + 1;
        }

        foreach ($daftar['tanpa_sesi'] as $p) {
            $acuan = $p->catatanSesi->max('tanggal_sesi') ?? $p->active_at;
            $nama = $p->kaderMinat->pluck('minat.nama')->filter()->join(', ');
            $this->notifikasi->keAdmin(
                'ambang_tanpa_sesi',
                'Pendampingan tanpa sesi >30 hari',
                "Pendampingan {$p->kader->name} minat {$nama} belum memiliki catatan sesi lebih dari 30 hari.",
                'pendampingan',
                $p->id,
                "ambang_tanpa_sesi:{$p->id}:".Waktu::wib($acuan)->toDateString(),
            );
            $jumlah['tanpa_sesi'] = ($jumlah['tanpa_sesi'] ?? 0) + 1;
        }

        foreach ($daftar['rujukan_menunggu'] as $r) {
            $this->notifikasi->keAdmin(
                'ambang_rujukan_menunggu',
                'Rujukan Mentor menunggu >3 hari kerja',
                "Rujukan {$r->siklusMinat->kader->name} minat {$r->siklusMinat->minat->nama} kepada {$r->mentor->name} belum direspons.",
                'rujukan',
                $r->id,
                "ambang_rujukan_menunggu:{$r->id}:{$r->created_at->timestamp}",
            );
            $jumlah['rujukan_menunggu'] = ($jumlah['rujukan_menunggu'] ?? 0) + 1;
        }

        foreach ($daftar['akun_dorman'] as $u) {
            $acuan = Waktu::wib($u->last_login_at ?? $u->created_at);
            $this->notifikasi->keAdmin(
                'ambang_dorman',
                'Akun dorman menunggu keputusan',
                "Akun {$u->name} tidak masuk selama 6 bulan berturut-turut. Tentukan nonaktifkan, biarkan aktif, atau aktifkan kembali.",
                'pengguna',
                $u->id,
                "ambang_dorman:{$u->id}:".$acuan->toDateString(),
            );
            $jumlah['akun_dorman'] = ($jumlah['akun_dorman'] ?? 0) + 1;
        }

        return $jumlah;
    }
}
