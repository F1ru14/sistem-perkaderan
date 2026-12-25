<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PendampinganResource;
use App\Http\Resources\RujukanResource;
use App\Http\Resources\SemesterResource;
use App\Models\Minat;
use App\Models\Pendampingan;
use App\Models\RujukanMentor;
use App\Models\Semester;
use App\Services\AnalitikService;
use App\Services\DasborService;
use App\Services\PemeliharaanService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DasborController extends Controller
{
    public function __construct(
        private DasborService $dasbor,
        private PemeliharaanService $pemeliharaan,
        private AnalitikService $analitik,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'kader') {
            $relasi = [
                'kader.kaderProfile', 'kader.tesMinatHasil', 'fasilitator', 'kaderMinat.minat', 'penugasan',
                'siklusMinat.kader', 'siklusMinat.kaderMinat', 'siklusMinat.minat.kompetensi',
                'siklusMinat.asesmen.skor.kompetensi', 'siklusMinat.rujukan.mentor.mentorProfile',
                'siklusMinat.rujukan.catatanPertemuan', 'siklusMinat.rujukan.riwayat', 'siklusMinat.rujukan.refleksi',
            ];
            $daftar = Pendampingan::with($relasi)
                ->where('kader_id', $user->id)
                ->orderByDesc('created_at')
                ->get();

            $hasil = $daftar->map(function (Pendampingan $p) {
                $progres = [
                    'total' => $p->penugasan->count(),
                    'diterima' => $p->penugasan->where('status', 'diterima')->count(),
                    'dikumpulkan' => $p->penugasan->where('status', 'dikumpulkan')->count(),
                    'revisi' => $p->penugasan->where('status', 'revisi')->count(),
                    'diberikan' => $p->penugasan->where('status', 'diberikan')->count(),
                ];
                $siap = (bool) $p->kader?->kaderProfile?->siap_rujukan;
                $langkahMap = [];
                $langkahUtama = '';
                foreach ($p->siklusMinat as $s) {
                    [$langkah] = $this->dasbor->langkahBerikutnya($p, $s, $progres, $siap);
                    $langkahMap[$s->id] = $langkah;
                    if ($langkahUtama === '' && $s->status === 'aktif') {
                        $langkahUtama = $langkah;
                    }
                }
                if ($langkahUtama === '' && $p->siklusMinat->isNotEmpty()) {
                    $langkahUtama = $langkahMap[$p->siklusMinat->first()->id] ?? '';
                }
                if ($langkahUtama === '') {
                    $langkahUtama = match ($p->status) {
                        'menunggu' => 'Menunggu respons Fasilitator',
                        'belum_terhubung' => 'Admin sedang menugaskan Fasilitator',
                        'ditolak' => 'Permintaan ditolak. Ajukan permintaan baru ke Fasilitator lain.',
                        'dibatalkan' => 'Permintaan dibatalkan. Kamu dapat mengajukan permintaan baru.',
                        'diakhiri' => 'Pendampingan telah diakhiri.',
                        default => '',
                    };
                }

                return (new PendampinganResource($p, 'kader', ['langkah_map' => $langkahMap, 'langkah_berikutnya' => $langkahUtama]))->resolve();
            })->values()->all();

            return response()->json(['data' => [
                'peran' => 'kader',
                'onboarding_selesai' => true,
                'pendampingan' => $hasil,
                'ada_minat_aktif' => Minat::where('status', 'aktif')->exists(),
            ]]);
        }

        if ($user->role === 'fasilitator') {
            $relasiDasar = [
                'kader.kaderProfile', 'kader.tesMinatHasil', 'fasilitator', 'kaderMinat.minat', 'penugasan',
                'siklusMinat.kader', 'siklusMinat.kaderMinat', 'siklusMinat.minat.kompetensi',
                'siklusMinat.asesmen.skor.kompetensi', 'siklusMinat.rujukan.mentor.mentorProfile',
                'siklusMinat.rujukan.catatanPertemuan', 'siklusMinat.rujukan.riwayat', 'siklusMinat.rujukan.refleksi',
            ];
            $permintaan = Pendampingan::with($relasiDasar)
                ->where('fasilitator_id', $user->id)
                ->where('status', 'menunggu')
                ->orderBy('created_at')
                ->get()
                ->map(fn ($p) => (new PendampinganResource($p, 'fasilitator'))->resolve())->values()->all();

            $binaanModel = Pendampingan::with(array_merge($relasiDasar, ['catatanSesi']))
                ->where('fasilitator_id', $user->id)
                ->where('status', 'aktif')
                ->orderBy('created_at')
                ->get();
            $binaan = $binaanModel->map(function (Pendampingan $p) {
                $tanda = $this->dasbor->tandaPendampingan($p, $p->penugasan, $p->siklusMinat);

                return (new PendampinganResource($p, 'fasilitator', ['tanda' => $tanda]))->resolve();
            })->values()->all();

            return response()->json(['data' => [
                'peran' => 'fasilitator',
                'beban' => count($binaan),
                'kapasitas' => $user->facilitatorProfile?->kapasitas ?? 0,
                'permintaan' => $permintaan,
                'binaan' => $binaan,
            ]]);
        }

        if ($user->role === 'mentor') {
            $rujukan = RujukanMentor::with([
                'siklusMinat.kader', 'siklusMinat.minat', 'siklusMinat.kaderMinat',
                'siklusMinat.pendampingan', 'mentor', 'catatanPertemuan', 'riwayat', 'refleksi',
            ])->where('mentor_id', $user->id)->orderByDesc('created_at')->get()
                ->map(fn ($r) => (new RujukanResource($r, 'mentor'))->resolve());

            return response()->json(['data' => [
                'peran' => 'mentor',
                'menunggu' => $rujukan->where('status', 'menunggu')->values()->all(),
                'berjalan' => $rujukan->where('status', 'diterima')->values()->all(),
                'riwayat' => $rujukan->whereIn('status', ['selesai', 'ditolak', 'dibatalkan'])->values()->all(),
            ]]);
        }

        abort(403, 'Anda tidak berwenang mengakses halaman ini.');
    }

    public function adminDasbor(Request $request)
    {
        $filter = $this->filter($request);
        $this->pemeliharaan->jalankan();
        $data = $this->dasbor->ringkasanAdmin($filter);
        $semesterAktif = Semester::where('aktif', true)->first();

        return response()->json(['data' => [
            'semester_aktif' => $semesterAktif ? (new SemesterResource($semesterAktif))->resolve() : null,
            'semester_terpilih' => $data['semester'] ? (new SemesterResource($data['semester']))->resolve() : null,
            'semesters' => SemesterResource::collection($data['semesters'])->resolve(),
            'filter' => $filter,
            'bulan' => $data['bulan'],
            'indikator' => $this->indikator($data),
            'operasional' => [
                'kader_terdaftar' => $data['kader_terdaftar'],
                'kader_aktif' => $data['kader_aktif'],
                'pendampingan_aktif' => $data['pendampingan_aktif'],
                'status_permintaan' => $data['status_permintaan']->all(),
                'rujukan_status' => $data['rujukan_status']->all(),
                'kelengkapan_asesmen' => $data['kelengkapan_asesmen'],
                'per_minat' => $data['per_minat']->all(),
                'per_fasilitator' => $data['per_fasilitator']->all(),
                'mentor_per_minat' => $data['mentor_per_minat']->all(),
                'mentor_per_rumpun' => $data['mentor_per_rumpun']->all(),
                'pendampingan_total' => $data['pendampingan_total'],
                'rujukan_total' => $data['rujukan_total'],
            ],
            'ambang' => [
                'permintaan_menunggu' => $data['ambang']['permintaan_menunggu']->map(fn ($p) => (new PendampinganResource($p, 'admin'))->resolve())->values()->all(),
                'permintaan_belum_terhubung' => $data['ambang']['permintaan_belum_terhubung']->map(fn ($p) => (new PendampinganResource($p, 'admin'))->resolve())->values()->all(),
                'penugasan_belum_lengkap' => $data['ambang']['penugasan_belum_lengkap']->map(fn ($p) => (new PendampinganResource($p, 'admin'))->resolve())->values()->all(),
                'penugasan_lewat_tenggat' => $data['ambang']['penugasan_lewat_tenggat']->map(fn ($t) => [
                    'id' => $t->id,
                    'pendampingan_id' => $t->pendampingan_id,
                    'judul' => $t->judul,
                    'status' => $t->status,
                    'tenggat' => $t->tenggat?->toDateString(),
                    'kader' => $t->pendampingan?->kader ? ['id' => $t->pendampingan->kader->id, 'nama' => $t->pendampingan->kader->name] : null,
                    'minat' => $t->pendampingan?->kaderMinat->pluck('minat.nama')->filter()->join(', '),
                ])->values()->all(),
                'penugasan_dikumpulkan' => $data['ambang']['penugasan_dikumpulkan']->map(fn ($t) => [
                    'id' => $t->id,
                    'pendampingan_id' => $t->pendampingan_id,
                    'judul' => $t->judul,
                    'status' => $t->status,
                    'tenggat' => $t->tenggat?->toDateString(),
                    'kader' => $t->pendampingan?->kader ? ['id' => $t->pendampingan->kader->id, 'nama' => $t->pendampingan->kader->name] : null,
                    'minat' => $t->pendampingan?->kaderMinat->pluck('minat.nama')->filter()->join(', '),
                ])->values()->all(),
                'tanpa_sesi' => $data['ambang']['tanpa_sesi']->map(fn ($p) => (new PendampinganResource($p, 'admin'))->resolve())->values()->all(),
                'asesmen_awal_terlambat' => $data['ambang']['asesmen_awal_terlambat']->map(fn ($s) => $this->ringkasSiklusAmbang($s))->values()->all(),
                'asesmen_akhir_terlambat' => $data['ambang']['asesmen_akhir_terlambat']->map(fn ($s) => $this->ringkasSiklusAmbang($s))->values()->all(),
                'rujukan_menunggu' => $data['ambang']['rujukan_menunggu']->map(fn ($r) => $this->ringkasRujukanAmbang($r))->values()->all(),
                'rujukan_selesai_belum_refleksi' => $data['ambang']['rujukan_selesai_belum_refleksi']->map(fn ($r) => $this->ringkasRujukanAmbang($r))->values()->all(),
                'akun_dorman' => $data['ambang']['akun_dorman']->map(fn ($u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'username' => $u->username,
                    'email' => $u->email,
                    'role' => $u->role,
                    'status' => $u->status,
                    'last_login_at' => $u->last_login_at?->toIso8601String(),
                    'created_at' => $u->created_at?->toIso8601String(),
                ])->values()->all(),
            ],
        ]]);
    }

    public function ringkasanBulanan(Request $request)
    {
        $filter = $this->filter($request);
        $data = $this->dasbor->ringkasanAdmin($filter);
        $this->analitik->catat('dasbor_dibuka', $request->user(), [
            'periode' => $data['semester']?->id ?? $data['bulan'],
        ]);

        return response()->json(['data' => [
            'semester_terpilih' => $data['semester'] ? (new SemesterResource($data['semester']))->resolve() : null,
            'semesters' => SemesterResource::collection($data['semesters'])->resolve(),
            'bulan' => $data['bulan'],
            'indikator' => $this->indikator($data),
            'sumber' => [
                ['jenis' => 'pendampingan', 'judul' => 'Pendampingan dibuat pada periode', 'jumlah' => $data['pendampingan_total']],
                ['jenis' => 'rujukan', 'judul' => 'Rujukan Mentor pada periode', 'jumlah' => $data['rujukan_total']],
                ['jenis' => 'kader_aktif', 'judul' => 'Kader aktif', 'jumlah' => $data['kader_aktif']],
                ['jenis' => 'kader_terdaftar', 'judul' => 'Kader terdaftar', 'jumlah' => $data['kader_terdaftar']],
            ],
        ]]);
    }

    private function ringkasSiklusAmbang($s): array
    {
        return [
            'id' => $s->id,
            'pendampingan_id' => $s->pendampingan_id,
            'status' => $s->status,
            'kader' => $s->kader ? ['id' => $s->kader->id, 'nama' => $s->kader->name] : null,
            'minat' => $s->minat ? ['id' => $s->minat->id, 'nama' => $s->minat->nama] : null,
            'active_at' => $s->active_at?->toIso8601String(),
            'review_opened_at' => $s->review_opened_at?->toIso8601String(),
        ];
    }

    private function ringkasRujukanAmbang($r): array
    {
        $s = $r->siklusMinat;

        return [
            'id' => $r->id,
            'status' => $r->status,
            'pendampingan_id' => $s?->pendampingan_id,
            'kader' => $s?->kader ? ['id' => $s->kader->id, 'nama' => $s->kader->name] : null,
            'minat' => $s?->minat ? ['id' => $s->minat->id, 'nama' => $s->minat->nama] : null,
            'mentor' => $r->mentor ? ['id' => $r->mentor->id, 'nama' => $r->mentor->name] : null,
            'created_at' => $r->created_at?->toIso8601String(),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function indikator(array $data): array
    {
        $bo = $data['bo'];
        $buat = fn (string $kode, string $judul, array $m) => [
            'kode' => $kode,
            'judul' => $judul,
            'pembilang' => $m['pembilang'],
            'penyebut' => $m['penyebut'],
            'teks' => $m['teks'],
            'nilai' => $m['nilai'],
        ];

        return [
            $buat('BO-001', '3 penugasan ditetapkan ≤14 hari', $bo['bo001']),
            $buat('BO-002', 'Permintaan diterima ≤7 hari', $bo['bo002']),
            $buat('BO-003', 'Pendampingan dengan ≥2 sesi per bulan', $bo['bo003']),
            $buat('BO-004', 'Kader meningkat ≥1 poin', $bo['bo004']),
            [
                'kode' => 'BO-005',
                'judul' => 'Kepatuhan pencatatan',
                'pembilang' => $data['pendampingan_total'],
                'penyebut' => $data['pendampingan_total'],
                'teks' => $data['pendampingan_total'].' pendampingan, '.$data['rujukan_total'].' rujukan tercatat',
                'nilai' => null,
            ],
            $buat('BO-006', 'Rujukan direspons ≤3 hari kerja', $bo['bo006_respons']),
            $buat('BO-006', 'Rujukan selesai dengan catatan hasil', $bo['bo006_selesai']),
        ];
    }

    /** @return array<string, mixed> */
    private function filter(Request $request): array
    {
        $data = $request->validate([
            'semester_id' => ['nullable', 'uuid', 'exists:semester,id'],
            'rumpun' => ['nullable', Rule::in(array_keys(Minat::RUMPUN))],
            'minat_id' => ['nullable', 'uuid', 'exists:minat,id'],
            'fasilitator_id' => ['nullable', 'uuid', 'exists:users,id'],
            'mentor_id' => ['nullable', 'uuid', 'exists:users,id'],
            'bulan' => ['nullable', 'date_format:Y-m'],
        ], [
            'semester_id.*' => 'Filter tidak valid.',
            'rumpun.in' => 'Filter tidak valid.',
            'minat_id.*' => 'Filter tidak valid.',
            'fasilitator_id.*' => 'Filter tidak valid.',
            'mentor_id.*' => 'Filter tidak valid.',
            'bulan.date_format' => 'Filter tidak valid.',
        ]);

        return array_filter($data, fn ($v) => $v !== null && $v !== '');
    }
}
