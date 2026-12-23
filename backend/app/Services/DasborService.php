<?php

namespace App\Services;

use App\Models\Minat;
use App\Models\Pendampingan;
use App\Models\PenugasanKader;
use App\Models\RujukanMentor;
use App\Models\Semester;
use App\Models\SiklusMinat;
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

    /** @return array{0: string, 1: string} */
    public function langkahBerikutnya(Pendampingan $p, SiklusMinat $s, array $progres, bool $siapRujukan): array
    {
        if ($p->status === 'menunggu') {
            return ['Menunggu respons Fasilitator', ''];
        }
        if ($p->status === 'belum_terhubung') {
            return ['Admin sedang menugaskan Fasilitator', ''];
        }
        if ($p->status === 'ditolak') {
            return ['Permintaan ditolak. Ajukan permintaan baru ke Fasilitator lain.', 'ajukan_ulang'];
        }
        if ($p->status === 'dibatalkan') {
            return ['Permintaan dibatalkan. Kamu dapat mengajukan permintaan baru.', 'ajukan_ulang'];
        }
        if ($p->status === 'diakhiri') {
            return ['Pendampingan telah diakhiri.', ''];
        }
        if ($s->status !== 'aktif') {
            return ['Siklus selesai. Kamu dapat memulai siklus baru untuk minat ini.', 'mulai_siklus'];
        }

        $asesmen = $s->relationLoaded('asesmen') ? $s->asesmen->keyBy('jenis') : collect();
        if (! $asesmen->has('awal')) {
            return ['Isi asesmen awal', 'asesmen_awal'];
        }
        if ($progres['revisi'] > 0) {
            return ['Kirim ulang revisi penugasan', 'penugasan'];
        }
        if ($progres['diberikan'] > 0) {
            return ['Kerjakan dan kirim penugasan', 'penugasan'];
        }
        if ($progres['dikumpulkan'] > 0) {
            return ['Menunggu tinjauan penugasan', 'penugasan'];
        }
        if ($progres['diterima'] < 3) {
            return ['Menunggu penugasan dari Fasilitator', 'penugasan'];
        }
        if ($s->review_opened_at) {
            if (! $asesmen->has('akhir')) {
                return ['Isi asesmen akhir', 'asesmen_akhir'];
            }

            return ['Menunggu Fasilitator menutup tinjauan akhir siklus', ''];
        }

        $rujukan = $s->relationLoaded('rujukan') ? $s->rujukan : collect();
        $selesaiBelumRefleksi = $rujukan->contains(fn ($r) => $r->status === 'selesai' && (! $r->refleksi || empty($r->refleksi->rencana_aksi)));
        if ($selesaiBelumRefleksi) {
            return ['Tulis refleksi dan rencana aksi', 'refleksi'];
        }
        if ($rujukan->contains(fn ($r) => in_array($r->status, ['menunggu', 'diterima'], true))) {
            return ['Rujukan Mentor sedang berjalan', 'rujukan'];
        }
        if ($siapRujukan && $rujukan->contains(fn ($r) => $r->status === 'selesai')) {
            return ['Menunggu Fasilitator membuka tinjauan akhir siklus', 'siklus'];
        }

        return ['Lanjutkan pendampingan bersama Fasilitator', 'siklus'];
    }

    /** @return array<int, string> */
    public function tandaPendampingan(Pendampingan $p, Collection $penugasan, Collection $siklus): array
    {
        $tanda = [];
        if ($p->status !== 'aktif') {
            return $tanda;
        }
        if ($penugasan->count() < 3 && $p->active_at && Waktu::hariKalender($p->active_at) > 14) {
            $tanda[] = '3 penugasan belum lengkap';
        }
        if ($penugasan->contains(fn (PenugasanKader $t) => $t->lewatTenggat())) {
            $tanda[] = 'Penugasan lewat tenggat';
        }
        if ($penugasan->contains('status', 'dikumpulkan')) {
            $tanda[] = 'Penugasan menunggu tinjauan';
        }
        foreach ($siklus as $s) {
            $asesmen = $s->asesmen->keyBy('jenis');
            if ($s->status === 'aktif' && ! $asesmen->has('awal') && $s->active_at && Waktu::hariKalender($s->active_at) > 7) {
                $tanda[] = 'Asesmen awal terlambat';
            }
            if ($s->review_opened_at && ! $asesmen->has('akhir') && Waktu::hariKalender($s->review_opened_at) > 14) {
                $tanda[] = 'Asesmen akhir terlambat';
            }
            foreach ($s->rujukan as $r) {
                if ($r->status === 'menunggu' && Waktu::hariKerja($r->created_at) > 3) {
                    $tanda[] = 'Rujukan menunggu >3 hari kerja';
                }
                if ($r->status === 'selesai' && $s->status === 'aktif' && (! $r->refleksi || empty($r->refleksi->rencana_aksi))) {
                    $tanda[] = 'Rujukan selesai belum direfleksikan';
                }
            }
        }
        $terakhir = $p->catatanSesi->max('tanggal_sesi');
        if ($p->active_at && Waktu::hariKalender($terakhir ?? $p->active_at) > 30) {
            $tanda[] = 'Tanpa sesi >30 hari';
        }

        return array_values(array_unique($tanda));
    }

    public function terapkanFilter(Builder $query, array $f, string $alias = 'pendampingan'): Builder
    {
        if (! empty($f['rumpun'])) {
            $query->whereHas('kaderMinat.minat', fn ($q) => $q->where('rumpun', $f['rumpun']));
        }
        if (! empty($f['minat_id'])) {
            $query->whereHas('kaderMinat', fn ($q) => $q->where('minat_id', $f['minat_id']));
        }
        if (! empty($f['fasilitator_id'])) {
            $query->where('fasilitator_id', $f['fasilitator_id']);
        }
        if (! empty($f['mentor_id'])) {
            $query->whereHas('siklusMinat.rujukan', fn ($q) => $q->where('mentor_id', $f['mentor_id']));
        }

        return $query;
    }

    /** @return array<string, mixed> */
    public function ringkasanAdmin(array $f): array
    {
        $semester = $this->semesterTerpilih($f);
        $semesters = Semester::orderByDesc('tanggal_mulai')->get();
        $bulan = $f['bulan'] ?? Waktu::now()->format('Y-m');
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = Waktu::now()->format('Y-m');
        }
        $batas = $this->batasPeriode($semester);

        $q = Pendampingan::with([
            'kader', 'fasilitator', 'kaderMinat.minat', 'penugasan',
            'catatanSesi', 'siklusMinat.minat', 'siklusMinat.asesmen.skor',
            'siklusMinat.rujukan.mentor', 'siklusMinat.rujukan.refleksi',
        ]);
        $this->terapkanFilter($q, $f);
        $semuaP = $q->get();

        $bo = [];
        // BO-001: 3 penugasan ditetapkan <=14 hari.
        $aktifPeriode = $semuaP->filter(fn (Pendampingan $p) => $p->active_at && $this->dalamPeriode($p->active_at, $batas));
        $ketigaTepat = $aktifPeriode->filter(function (Pendampingan $p) {
            if ($p->penugasan->count() < 3) {
                return false;
            }
            $terakhir = $p->penugasan->sortByDesc('created_at')->first();

            return $terakhir && Waktu::hariKalender($p->active_at, $terakhir->created_at) <= 14;
        });
        $bo['bo001'] = $this->persen($ketigaTepat->count(), $aktifPeriode->count());

        // BO-002: permintaan diterima <=7 hari.
        $dibuatPeriode = $semuaP->filter(fn (Pendampingan $p) => $this->dalamPeriode($p->created_at, $batas));
        $bo['bo002'] = $this->persen(
            $dibuatPeriode->filter(fn (Pendampingan $p) => $p->active_at && Waktu::hariKalender($p->created_at, $p->active_at) <= 7)->count(),
            $dibuatPeriode->count(),
        );

        // BO-003: pendampingan aktif pada bulan terpilih dengan >=2 sesi di bulan itu.
        $awalBulan = Carbon::createFromFormat('Y-m-d', $bulan.'-01', Waktu::TZ)->startOfDay();
        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $awalUtc = $awalBulan->copy()->setTimezone('UTC');
        $akhirUtc = $akhirBulan->copy()->setTimezone('UTC');
        $padaBulan = $semuaP->filter(function (Pendampingan $p) use ($awalUtc, $akhirUtc) {
            if (! $p->active_at || $p->active_at->greaterThan($akhirUtc)) {
                return false;
            }

            return $p->closed_at === null || $p->closed_at->greaterThanOrEqualTo($awalUtc);
        });
        $bo['bo003'] = $this->persen(
            $padaBulan->filter(fn (Pendampingan $p) => $p->catatanSesi->filter(fn ($s) => $s->tanggal_sesi->toDateString() >= $awalBulan->toDateString() && $s->tanggal_sesi->toDateString() <= $akhirBulan->toDateString())->count() >= 2)->count(),
            $padaBulan->count(),
        );

        $cocokSiklus = function (SiklusMinat $s) use ($f) {
            if (! empty($f['rumpun']) && $s->minat?->rumpun !== $f['rumpun']) {
                return false;
            }
            if (! empty($f['minat_id']) && $s->minat_id !== $f['minat_id']) {
                return false;
            }
            if (! empty($f['mentor_id']) && ! $s->rujukan->contains('mentor_id', $f['mentor_id'])) {
                return false;
            }

            return true;
        };

        // BO-004: Kader unik dengan >=1 siklus minat selesai berasesmen lengkap dan meningkat >=1.
        $penyebutKader = [];
        $pembilangKader = [];
        foreach ($semuaP as $p) {
            foreach ($p->siklusMinat as $s) {
                if (! $cocokSiklus($s) || $s->status !== 'selesai' || ! $this->dalamPeriode($s->closed_at ?? $s->review_closed_at, $batas)) {
                    continue;
                }
                $asesmen = $s->asesmen->keyBy('jenis');
                if (! $asesmen->has('awal') || ! $asesmen->has('akhir')) {
                    continue;
                }
                $penyebutKader[$s->kader_id] = true;
                $awalMap = $asesmen['awal']->skor->pluck('skor', 'kompetensi_id');
                $akhirMap = $asesmen['akhir']->skor->pluck('skor', 'kompetensi_id');
                foreach ($awalMap as $kompId => $nilaiAwal) {
                    if ($akhirMap->has($kompId) && ((int) $akhirMap[$kompId] - (int) $nilaiAwal) >= 1) {
                        $pembilangKader[$s->kader_id] = true;
                        break;
                    }
                }
            }
        }
        $bo['bo004'] = $this->persen(count($pembilangKader), count($penyebutKader));

        // BO-006: rujukan dibuat dalam periode.
        $rujukanPeriode = collect();
        if ($semester) {
            foreach ($semuaP as $p) {
                foreach ($p->siklusMinat as $s) {
                    if (! $cocokSiklus($s)) {
                        continue;
                    }
                    foreach ($s->rujukan as $r) {
                        if (! $this->dalamPeriode($r->created_at, $batas)) {
                            continue;
                        }
                        if (! empty($f['mentor_id']) && $r->mentor_id !== $f['mentor_id']) {
                            continue;
                        }
                        $rujukanPeriode->push($r);
                    }
                }
            }
        }
        $bo['bo006_respons'] = $this->persen(
            $rujukanPeriode->filter(fn (RujukanMentor $r) => $r->responded_at !== null && Waktu::hariKerja($r->created_at, $r->responded_at) <= 3)->count(),
            $rujukanPeriode->count(),
        );
        $bo['bo006_selesai'] = $this->persen(
            $rujukanPeriode->filter(fn (RujukanMentor $r) => $r->status === 'selesai' && filled($r->catatan_hasil))->count(),
            $rujukanPeriode->count(),
        );

        $pendampinganAktif = $semuaP->where('status', 'aktif');
        $semuaPeriode = $semester ? $dibuatPeriode : collect();
        $statusPermintaan = $semuaPeriode->groupBy('status')->map->count();

        $siklusAktif = $pendampinganAktif->flatMap(fn ($p) => $p->siklusMinat->where('status', 'aktif'));

        $perMinat = $semuaP->flatMap(fn ($p) => $p->siklusMinat)
            ->filter($cocokSiklus)
            ->groupBy(fn ($s) => $s->minat->rumpun.'|'.$s->minat_id)
            ->map(function (Collection $items) {
                $minat = $items->first()->minat;

                return ['rumpun' => $minat->rumpunLabel(), 'minat' => $minat->nama, 'jumlah' => $items->count()];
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

        $mentorAktif = User::where('role', 'mentor')->where('status', 'aktif')->with('minatMentor')->get();
        $mentorPerRumpun = collect(Minat::RUMPUN)
            ->map(fn (string $label, string $rumpun) => [
                'rumpun' => $rumpun,
                'label' => $label,
                'jumlah' => $mentorAktif->filter(fn (User $u) => $u->minatMentor->contains('rumpun', $rumpun))->count(),
            ])->values();

        $kelengkapan = [
            'total_aktif' => $siklusAktif->count(),
            'asesmen_awal' => $siklusAktif->filter(fn ($s) => $s->asesmen->contains('jenis', 'awal'))->count(),
            'asesmen_akhir' => $siklusAktif->filter(fn ($s) => $s->asesmen->contains('jenis', 'akhir'))->count(),
        ];

        $rujukanStatus = $rujukanPeriode->groupBy('status')->map->count();

        $ambang = $this->filterAmbang($this->pemeliharaan->daftarAmbang(), $f);

        return [
            'semester' => $semester,
            'semesters' => $semesters,
            'bulan' => $bulan,
            'bo' => $bo,
            'kader_terdaftar' => User::where('role', 'kader')->where('status', 'aktif')->count(),
            'kader_aktif' => Pendampingan::where('status', 'aktif')->distinct('kader_id')->count('kader_id'),
            'status_permintaan' => $statusPermintaan,
            'pendampingan_aktif' => $pendampinganAktif->count(),
            'per_minat' => $perMinat,
            'per_fasilitator' => $perFasilitator,
            'mentor_per_minat' => $mentorPerMinat,
            'mentor_per_rumpun' => $mentorPerRumpun,
            'kelengkapan_asesmen' => $kelengkapan,
            'rujukan_status' => $rujukanStatus,
            'rujukan_total' => $rujukanPeriode->count(),
            'pendampingan_total' => $semester ? $dibuatPeriode->count() : 0,
            'ambang' => $ambang,
        ];
    }

    private function filterAmbang(array $ambang, array $f): array
    {
        $cocokPendampingan = function (Pendampingan $p) use ($f) {
            if (! empty($f['rumpun']) && ! $p->kaderMinat->contains(fn ($km) => $km->minat?->rumpun === $f['rumpun'])) {
                return false;
            }
            if (! empty($f['minat_id']) && ! $p->kaderMinat->contains('minat_id', $f['minat_id'])) {
                return false;
            }
            if (! empty($f['fasilitator_id']) && $p->fasilitator_id !== $f['fasilitator_id']) {
                return false;
            }
            if (! empty($f['mentor_id']) && ! $p->siklusMinat->contains(fn ($s) => $s->rujukan->contains('mentor_id', $f['mentor_id']))) {
                return false;
            }

            return true;
        };

        foreach (['permintaan_menunggu', 'permintaan_belum_terhubung', 'penugasan_belum_lengkap', 'tanpa_sesi'] as $kunci) {
            $ambang[$kunci] = $ambang[$kunci]->filter($cocokPendampingan)->values();
        }
        $ambang['penugasan_lewat_tenggat'] = $ambang['penugasan_lewat_tenggat']
            ->filter(fn ($t) => $cocokPendampingan($t->pendampingan))
            ->values();
        $ambang['penugasan_dikumpulkan'] = $ambang['penugasan_dikumpulkan']
            ->filter(fn ($t) => $cocokPendampingan($t->pendampingan))
            ->values();
        foreach (['asesmen_awal_terlambat', 'asesmen_akhir_terlambat'] as $kunci) {
            $ambang[$kunci] = $ambang[$kunci]
                ->filter(fn ($s) => $cocokPendampingan($s->pendampingan))
                ->values();
        }
        $ambang['rujukan_menunggu'] = $ambang['rujukan_menunggu']
            ->filter(fn ($r) => $cocokPendampingan($r->siklusMinat->pendampingan) && (empty($f['mentor_id']) || $r->mentor_id === $f['mentor_id']))
            ->values();
        $ambang['rujukan_selesai_belum_refleksi'] = $ambang['rujukan_selesai_belum_refleksi']
            ->filter(fn ($r) => $cocokPendampingan($r->siklusMinat->pendampingan) && (empty($f['mentor_id']) || $r->mentor_id === $f['mentor_id']))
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

    private function dalamPeriode($waktu, ?array $batas): bool
    {
        if (! $batas || ! $waktu) {
            return false;
        }
        $w = Carbon::parse($waktu)->setTimezone('UTC');

        return $w->between($batas[0], $batas[1]);
    }

    /** @return array{pembilang: int, penyebut: int, teks: string, nilai: float|null} */
    private function persen(int $pembilang, int $penyebut): array
    {
        if ($penyebut === 0) {
            return ['pembilang' => 0, 'penyebut' => 0, 'teks' => '—', 'nilai' => null];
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
