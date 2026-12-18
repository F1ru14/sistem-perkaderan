<?php

namespace App\Services;

use App\Models\Asesmen;
use App\Models\Minat;
use App\Models\Pendampingan;
use App\Models\RujukanMentor;
use App\Models\Semester;
use App\Models\User;
use App\Support\Waktu;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DasborService
{
    public function __construct(private PemeliharaanService $pemeliharaan) {}

    public function semesterTerpilih(array $filter): ?Semester
    {
        if (! empty($filter['semester_id'])) {
            return Semester::find($filter['semester_id']);
        }

        return Semester::where('aktif', true)->first();
    }

    /** @return array<int, string> */
    public function langkahBerikutnya(Pendampingan $p): array
    {
        if ($p->status === 'menunggu') {
            return ['Menunggu respons Fasilitator', ''];
        }
        if ($p->status === 'belum_terhubung') {
            return ['Admin sedang menugaskan Fasilitator', ''];
        }
        if ($p->status === 'ditolak') {
            return ['Permintaan ditolak. Ajukan permintaan baru ke Fasilitator lain.', ''];
        }
        if (in_array($p->status, ['dibatalkan', 'diakhiri'], true)) {
            return ['Siklus berakhir. Anda dapat memulai permintaan baru untuk minat ini.', ''];
        }
        if ($p->status === 'selesai') {
            return ['Siklus selesai. Anda dapat memulai siklus baru untuk minat ini.', ''];
        }

        $asesmen = $p->asesmen->keyBy('jenis');
        if (! $asesmen->has('awal')) {
            return ['Isi asesmen awal', 'asesmen-awal'];
        }
        if ($p->rencana && $p->rencana->status === 'draf') {
            return ['Lengkapi dan terbitkan rencana pengembangan', 'rencana'];
        }
        if ($p->review_opened_at) {
            if (! $asesmen->has('akhir')) {
                return ['Isi asesmen akhir', 'asesmen-akhir'];
            }

            return ['Menunggu Fasilitator menutup tinjauan akhir siklus', ''];
        }
        $sesiTerbaru = $p->catatanSesi->sortByDesc('tanggal_sesi')->first();
        if ($sesiTerbaru && ! $sesiTerbaru->refleksi) {
            return ['Tulis refleksi sesi terbaru', 'sesi'];
        }

        return ['Lanjutkan pendampingan bersama Fasilitator', 'sesi'];
    }

    /** @return array<int, string> */
    public function tandaPendampingan(Pendampingan $p): array
    {
        $tanda = [];
        if ($p->status !== 'aktif') {
            return $tanda;
        }
        $rencana = $p->rencana;
        if ($rencana && $rencana->status === 'draf' && $p->active_at && Waktu::hariKalender($p->active_at) > 14) {
            $tanda[] = 'Rencana belum diterbitkan >14 hari';
        }
        $jenisAsesmen = $p->asesmen->pluck('jenis')->all();
        if (! in_array('awal', $jenisAsesmen, true) && $p->active_at && Waktu::hariKalender($p->active_at) > 7) {
            $tanda[] = 'Asesmen awal terlambat';
        }
        if ($p->review_opened_at && ! in_array('akhir', $jenisAsesmen, true) && Waktu::hariKalender($p->review_opened_at) > 14) {
            $tanda[] = 'Asesmen akhir terlambat';
        }
        $terakhir = $p->catatanSesi->max('tanggal_sesi');
        if ($p->active_at && Waktu::hariKalender($terakhir ?? $p->active_at) > 30) {
            $tanda[] = 'Tanpa sesi >30 hari';
        }
        foreach ($p->rujukan as $r) {
            if ($r->status === 'menunggu' && Waktu::hariKerja($r->created_at) > 3) {
                $tanda[] = 'Rujukan menunggu >3 hari kerja';
            }
            if ($r->status === 'diterima') {
                $tanda[] = 'Rujukan diterima sedang berjalan';
            }
        }

        return array_values(array_unique($tanda));
    }

    public function terapkanFilter(Builder $query, array $f, string $alias = 'pendampingan'): Builder
    {
        if (! empty($f['rumpun'])) {
            $query->whereHas('minat', fn ($q) => $q->where('rumpun', $f['rumpun']));
        }
        if (! empty($f['minat_id'])) {
            $query->where('minat_id', $f['minat_id']);
        }
        if (! empty($f['fasilitator_id'])) {
            $query->where('fasilitator_id', $f['fasilitator_id']);
        }
        if (! empty($f['mentor_id'])) {
            $query->whereHas('rujukan', fn ($q) => $q->where('mentor_id', $f['mentor_id']));
        }

        return $query;
    }

    /** @return array<int, string> */
    public function ringkasanAdmin(array $f): array
    {
        $semester = $this->semesterTerpilih($f);
        $semesters = Semester::orderByDesc('tanggal_mulai')->get();
        $bulan = $f['bulan'] ?? Waktu::now()->format('Y-m');
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = Waktu::now()->format('Y-m');
        }
        $batas = $this->batasPeriode($semester);

        $pendampinganPeriode = collect();
        if ($semester) {
            $q = Pendampingan::with(['minat', 'kader', 'fasilitator', 'rencana', 'asesmen.skor']);
            $this->terapkanFilter($q, $f);
            $this->batasiPeriode($q, $batas, 'created_at');
            $pendampinganPeriode = $q->get();
        }

        $bo = [];

        // BO-001: rencana disetujui dalam 14 hari sejak pendampingan aktif.
        $aktifPeriode = $pendampinganPeriode->filter(fn ($p) => $p->active_at && $this->dalamPeriode($p->active_at, $batas));
        $bo['bo001'] = $this->persen(
            $aktifPeriode->filter(fn ($p) => $p->rencana && $p->rencana->published_at && Waktu::hariKalender($p->active_at, $p->rencana->published_at) <= 14)->count(),
            $aktifPeriode->count(),
        );

        // BO-002: permintaan diterima <=7 hari.
        $bo['bo002'] = $this->persen(
            $pendampinganPeriode->filter(fn ($p) => $p->active_at && Waktu::hariKalender($p->created_at, $p->active_at) <= 7)->count(),
            $pendampinganPeriode->count(),
        );

        // BO-003: pendampingan aktif pada bulan terpilih dengan >=2 sesi di bulan itu.
        $awalBulan = Carbon::createFromFormat('Y-m-d', $bulan.'-01', Waktu::TZ)->startOfDay();
        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $awalUtc = $awalBulan->copy()->setTimezone('UTC');
        $akhirUtc = $akhirBulan->copy()->setTimezone('UTC');
        $qBulan = Pendampingan::query()
            ->whereIn('status', ['aktif', 'selesai', 'diakhiri'])
            ->whereNotNull('active_at')
            ->where('active_at', '<=', $akhirUtc)
            ->where(fn ($q) => $q->whereNull('closed_at')->orWhere('closed_at', '>=', $awalUtc))
            ->withCount(['catatanSesi as sesi_bulan' => fn ($q) => $q->whereBetween('tanggal_sesi', [$awalBulan->toDateString(), $akhirBulan->toDateString()])]);
        $this->terapkanFilter($qBulan, $f);
        $padaBulan = $qBulan->get();
        $bo['bo003'] = $this->persen(
            $padaBulan->filter(fn ($p) => $p->sesi_bulan >= 2)->count(),
            $padaBulan->count(),
        );

        // BO-004: kader meningkat >=1 poin pada >=1 kompetensi (asesmen awal & akhir lengkap).
        $selesaiPeriode = $pendampinganPeriode->filter(fn ($p) => $p->status === 'selesai');
        $terasesmen = 0;
        $meningkat = 0;
        foreach ($selesaiPeriode as $p) {
            $asesmen = $p->asesmen->keyBy('jenis');
            if (! $asesmen->has('awal') || ! $asesmen->has('akhir')) {
                continue;
            }
            $terasesmen++;
            $awal = $asesmen['awal']->skor->pluck('skor', 'kompetensi_id');
            $akhir = $asesmen['akhir']->skor->pluck('skor', 'kompetensi_id');
            foreach ($awal as $kompetensiId => $nilaiAwal) {
                if ($akhir->has($kompetensiId) && ((int) $akhir[$kompetensiId] - (int) $nilaiAwal) >= 1) {
                    $meningkat++;
                    break;
                }
            }
        }
        $bo['bo004'] = $this->persen($meningkat, $terasesmen);

        // BO-006: respons <=3 hari kerja dan selesai dengan catatan hasil.
        $rujukanPeriode = collect();
        if ($semester) {
            $qR = RujukanMentor::with(['pendampingan.minat', 'mentor']);
            if (! empty($f['rumpun']) || ! empty($f['minat_id']) || ! empty($f['fasilitator_id'])) {
                $qR->whereHas('pendampingan', function ($q) use ($f) {
                    $this->terapkanFilter($q, $f);
                });
            }
            if (! empty($f['mentor_id'])) {
                $qR->where('mentor_id', $f['mentor_id']);
            }
            $this->batasiPeriode($qR, $batas, 'created_at');
            $rujukanPeriode = $qR->get();
        }
        $bo['bo006_respons'] = $this->persen(
            $rujukanPeriode->filter(fn ($r) => $r->responded_at !== null && Waktu::hariKerja($r->created_at, $r->responded_at) <= 3)->count(),
            $rujukanPeriode->count(),
        );
        $bo['bo006_selesai'] = $this->persen(
            $rujukanPeriode->filter(fn ($r) => $r->status === 'selesai' && filled($r->catatan_hasil))->count(),
            $rujukanPeriode->count(),
        );

        // Ringkasan operasional (berdasarkan filter, periode untuk yang relevan).
        $qAktif = Pendampingan::with(['minat', 'kader', 'fasilitator', 'asesmen', 'rencana', 'catatanSesi', 'rujukan']);
        $qAktif->where('status', 'aktif');
        $this->terapkanFilter($qAktif, $f);
        $pendampinganAktif = $qAktif->get();

        $qSemua = Pendampingan::with(['minat']);
        $this->terapkanFilter($qSemua, $f);
        if ($semester) {
            $this->batasiPeriode($qSemua, $batas, 'created_at');
        }
        $semuaPeriode = $semester ? $qSemua->get() : collect();

        $statusPermintaan = $semuaPeriode->groupBy('status')->map->count();

        $perMinat = $pendampinganAktif->groupBy(fn ($p) => $p->minat->rumpun.'|'.$p->minat_id)
            ->map(function (Collection $items) {
                $minat = $items->first()->minat;

                return [
                    'rumpun' => $minat->rumpunLabel(),
                    'minat' => $minat->nama,
                    'jumlah' => $items->count(),
                ];
            })->values()->sortBy(fn ($r) => $r['rumpun'].'|'.$r['minat'])->values();

        $perFasilitator = User::where('role', 'fasilitator')->where('status', 'aktif')
            ->with('facilitatorProfile')->orderBy('name')->get()
            ->map(fn (User $u) => [
                'nama' => $u->name,
                'aktif' => Pendampingan::where('fasilitator_id', $u->id)->where('status', 'aktif')->count(),
                'kapasitas' => $u->facilitatorProfile?->kapasitas ?? 0,
            ]);

        $mentorPerMinat = Minat::where('status', 'aktif')
            ->withCount(['mentors as mentor_aktif' => fn ($q) => $q->where('users.status', 'aktif')])
            ->orderBy('nama')->get()
            ->map(fn ($m) => ['nama' => $m->nama, 'rumpun' => $m->rumpunLabel(), 'jumlah' => $m->mentor_aktif]);

        $kelengkapan = [
            'total_aktif' => $pendampinganAktif->count(),
            'asesmen_awal' => $pendampinganAktif->filter(fn ($p) => $p->asesmen->contains('jenis', 'awal'))->count(),
            'asesmen_akhir' => $pendampinganAktif->filter(fn ($p) => $p->asesmen->contains('jenis', 'akhir'))->count(),
        ];

        $rujukanStatus = $rujukanPeriode->groupBy('status')->map->count();

        $ambang = $this->filterAmbang($this->pemeliharaan->daftarAmbang(), $f);

        $kaderAktif = Pendampingan::where('status', 'aktif');
        $this->terapkanFilter($kaderAktif, $f);

        return [
            'semester' => $semester,
            'semesters' => $semesters,
            'bulan' => $bulan,
            'bo' => $bo,
            'kader_terdaftar' => User::where('role', 'kader')->where('status', 'aktif')->count(),
            'kader_aktif' => $kaderAktif->distinct('kader_id')->count('kader_id'),
            'status_permintaan' => $statusPermintaan,
            'pendampingan_aktif' => $pendampinganAktif->count(),
            'per_minat' => $perMinat,
            'per_fasilitator' => $perFasilitator,
            'mentor_per_minat' => $mentorPerMinat,
            'kelengkapan_asesmen' => $kelengkapan,
            'rujukan_status' => $rujukanStatus,
            'rujukan_total' => $rujukanPeriode->count(),
            'pendampingan_total' => $semuaPeriode->count(),
            'ambang' => $ambang,
        ];
    }

    private function filterAmbang(array $ambang, array $f): array
    {
        $cocokPendampingan = function ($p) use ($f) {
            if (! empty($f['rumpun']) && $p->minat->rumpun !== $f['rumpun']) {
                return false;
            }
            if (! empty($f['minat_id']) && $p->minat_id !== $f['minat_id']) {
                return false;
            }
            if (! empty($f['fasilitator_id']) && $p->fasilitator_id !== $f['fasilitator_id']) {
                return false;
            }

            return true;
        };

        foreach (['permintaan_menunggu', 'permintaan_belum_terhubung', 'rencana_draf', 'tanpa_sesi', 'asesmen_awal_terlambat', 'asesmen_akhir_terlambat'] as $kunci) {
            $ambang[$kunci] = $ambang[$kunci]->filter($cocokPendampingan)->values();
        }

        $ambang['rujukan_menunggu'] = $ambang['rujukan_menunggu']
            ->filter(fn ($r) => $cocokPendampingan($r->pendampingan) && (empty($f['mentor_id']) || $r->mentor_id === $f['mentor_id']))
            ->values();

        return $ambang;
    }

    private function batasPeriode(?Semester $semester): ?array
    {
        if (! $semester) {
            return null;
        }

        $mulai = Carbon::parse($semester->tanggal_mulai->toDateString().' 00:00:00', Waktu::TZ)->setTimezone('UTC');
        $selesai = Carbon::parse($semester->tanggal_selesai->toDateString().' 23:59:59', Waktu::TZ)->setTimezone('UTC');

        return [$mulai, $selesai];
    }

    private function batasiPeriode(Builder $query, ?array $batas, string $kolom): void
    {
        if ($batas) {
            $query->whereBetween($kolom, $batas);
        }
    }

    private function dalamPeriode($waktu, ?array $batas): bool
    {
        if (! $batas) {
            return false;
        }
        $w = Carbon::parse($waktu)->setTimezone('UTC');

        return $w->between($batas[0], $batas[1]);
    }

    /** @return array{pembilang: int, penyebut: int, teks: string, nilai: float|null} */
    private function persen(int $pembilang, int $penyebut): array
    {
        if ($penyebut === 0) {
            return ['pembilang' => 0, 'penyebut' => 0, 'teks' => '-', 'nilai' => null];
        }

        $nilai = round($pembilang / $penyebut * 100, 1);

        return [
            'pembilang' => $pembilang,
            'penyebut' => $penyebut,
            'teks' => number_format($nilai, 1, ',', '.').'%',
            'nilai' => $nilai,
        ];
    }
}
