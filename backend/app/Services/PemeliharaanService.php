<?php

namespace App\Services;

use App\Models\Pendampingan;
use App\Models\RujukanMentor;
use App\Models\User;
use App\Support\Waktu;
use Illuminate\Support\Collection;

class PemeliharaanService
{
    public function __construct(private NotifikasiService $notifikasi) {}

    /**
     * @return array{
     *   permintaan_menunggu: Collection,
     *   permintaan_belum_terhubung: Collection,
     *   rencana_draf: Collection,
     *   tanpa_sesi: Collection,
     *   rujukan_menunggu: Collection,
     *   asesmen_awal_terlambat: Collection,
     *   asesmen_akhir_terlambat: Collection,
     *   akun_dorman: Collection
     * }
     */
    public function daftarAmbang(): array
    {
        $permintaanMenunggu = Pendampingan::with(['kader', 'minat'])
            ->where('status', 'menunggu')
            ->get()
            ->filter(fn (Pendampingan $p) => Waktu::hariKalender($p->created_at) > 3)
            ->values();

        $belumTerhubung = Pendampingan::with(['kader', 'minat'])
            ->where('status', 'belum_terhubung')
            ->get()
            ->filter(fn (Pendampingan $p) => Waktu::hariKalender($p->created_at) > 7)
            ->values();

        $rencanaDraf = Pendampingan::with(['kader', 'minat', 'fasilitator'])
            ->where('status', 'aktif')
            ->whereNotNull('active_at')
            ->whereHas('rencana', fn ($q) => $q->where('status', 'draf'))
            ->get()
            ->filter(fn (Pendampingan $p) => Waktu::hariKalender($p->active_at) > 14)
            ->values();

        $tanpaSesi = Pendampingan::with(['kader', 'minat', 'fasilitator', 'catatanSesi'])
            ->where('status', 'aktif')
            ->whereNotNull('active_at')
            ->get()
            ->filter(function (Pendampingan $p) {
                $terakhir = $p->catatanSesi->max('tanggal_sesi');

                return Waktu::hariKalender($terakhir ?? $p->active_at) > 30;
            })
            ->values();

        $rujukanMenunggu = RujukanMentor::with(['pendampingan.kader', 'pendampingan.minat', 'mentor'])
            ->where('status', 'menunggu')
            ->get()
            ->filter(fn (RujukanMentor $r) => Waktu::hariKerja($r->created_at) > 3)
            ->values();

        $asesmenAwalTerlambat = Pendampingan::with(['kader', 'minat', 'fasilitator'])
            ->where('status', 'aktif')
            ->whereNotNull('active_at')
            ->whereDoesntHave('asesmen', fn ($q) => $q->where('jenis', 'awal'))
            ->get()
            ->filter(fn (Pendampingan $p) => Waktu::hariKalender($p->active_at) > 7)
            ->values();

        $asesmenAkhirTerlambat = Pendampingan::with(['kader', 'minat', 'fasilitator'])
            ->where('status', 'aktif')
            ->whereNotNull('review_opened_at')
            ->whereDoesntHave('asesmen', fn ($q) => $q->where('jenis', 'akhir'))
            ->get()
            ->filter(fn (Pendampingan $p) => Waktu::hariKalender($p->review_opened_at) > 14)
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
            'rencana_draf' => $rencanaDraf,
            'tanpa_sesi' => $tanpaSesi,
            'rujukan_menunggu' => $rujukanMenunggu,
            'asesmen_awal_terlambat' => $asesmenAwalTerlambat,
            'asesmen_akhir_terlambat' => $asesmenAkhirTerlambat,
            'akun_dorman' => $akunDorman,
        ];
    }

    /** @return array<string, int> */
    public function jalankan(): array
    {
        $daftar = $this->daftarAmbang();
        $jumlah = [];

        foreach ($daftar['permintaan_menunggu'] as $p) {
            $this->notifikasi->keAdmin(
                'ambang_permintaan_menunggu',
                'Permintaan menunggu >3 hari',
                "Permintaan {$p->kader->name} untuk minat {$p->minat->nama} belum direspons lebih dari 3 hari.",
                'pendampingan',
                $p->id,
                "ambang_permintaan_menunggu:{$p->id}:{$p->created_at->timestamp}",
            );
            $jumlah['permintaan_menunggu'] = ($jumlah['permintaan_menunggu'] ?? 0) + 1;
        }

        foreach ($daftar['permintaan_belum_terhubung'] as $p) {
            $this->notifikasi->keAdmin(
                'ambang_belum_terhubung',
                'Permintaan belum terhubung >7 hari',
                "Permintaan {$p->kader->name} untuk minat {$p->minat->nama} belum memiliki Fasilitator lebih dari 7 hari.",
                'pendampingan',
                $p->id,
                "ambang_belum_terhubung:{$p->id}:{$p->created_at->timestamp}",
            );
            $jumlah['permintaan_belum_terhubung'] = ($jumlah['permintaan_belum_terhubung'] ?? 0) + 1;
        }

        foreach ($daftar['rencana_draf'] as $p) {
            $this->notifikasi->keAdmin(
                'ambang_rencana_draf',
                'Rencana belum diterbitkan >14 hari',
                "Rencana pengembangan {$p->kader->name} minat {$p->minat->nama} masih draf lebih dari 14 hari.",
                'pendampingan',
                $p->id,
                "ambang_rencana_draf:{$p->id}:{$p->active_at->timestamp}",
            );
            $jumlah['rencana_draf'] = ($jumlah['rencana_draf'] ?? 0) + 1;
        }

        foreach ($daftar['tanpa_sesi'] as $p) {
            $acuan = $p->catatanSesi->max('tanggal_sesi') ?? $p->active_at;
            $this->notifikasi->keAdmin(
                'ambang_tanpa_sesi',
                'Pendampingan tanpa sesi >30 hari',
                "Pendampingan {$p->kader->name} minat {$p->minat->nama} belum memiliki catatan sesi lebih dari 30 hari.",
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
                "Rujukan {$r->pendampingan->kader->name} minat {$r->pendampingan->minat->nama} kepada {$r->mentor->name} belum direspons.",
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
