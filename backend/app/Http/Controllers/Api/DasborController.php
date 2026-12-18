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
            $pendampingan = Pendampingan::with(['minat', 'fasilitator', 'rencana.tujuan', 'asesmen', 'catatanSesi.refleksi', 'rujukan.mentor'])
                ->where('kader_id', $user->id)
                ->orderByDesc('created_at')
                ->get()
                ->map(function (Pendampingan $p) {
                    $res = (new PendampinganResource($p))->resolve();
                    [$langkah] = $this->dasbor->langkahBerikutnya($p);

                    return array_merge($res, ['langkah_berikutnya' => $langkah]);
                })->values()->all();

            return response()->json(['data' => [
                'peran' => 'kader',
                'pendampingan' => $pendampingan,
                'ada_minat_aktif' => Minat::where('status', 'aktif')->exists(),
            ]]);
        }

        if ($user->role === 'fasilitator') {
            $permintaan = Pendampingan::with(['minat', 'kader', 'fasilitator', 'rencana.tujuan', 'asesmen', 'rujukan.mentor'])
                ->where('fasilitator_id', $user->id)
                ->where('status', 'menunggu')
                ->orderBy('created_at')
                ->get()
                ->map(fn ($p) => (new PendampinganResource($p))->resolve())->values()->all();

            $binaan = Pendampingan::with(['minat', 'kader', 'fasilitator', 'rencana.tujuan', 'asesmen', 'catatanSesi', 'rujukan.mentor'])
                ->where('fasilitator_id', $user->id)
                ->where('status', 'aktif')
                ->orderBy('created_at')
                ->get()
                ->map(function (Pendampingan $p) {
                    $res = (new PendampinganResource($p))->resolve();
                    $res['tanda'] = $this->dasbor->tandaPendampingan($p);

                    return $res;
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
            $rujukan = RujukanMentor::with(['pendampingan.minat', 'pendampingan.kader', 'mentor', 'tujuan', 'riwayat', 'refleksi'])
                ->where('mentor_id', $user->id)
                ->orderByDesc('created_at')
                ->get()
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
                'pendampingan_total' => $data['pendampingan_total'],
                'rujukan_total' => $data['rujukan_total'],
            ],
            'ambang' => [
                'permintaan_menunggu' => $data['ambang']['permintaan_menunggu']->map(fn ($p) => (new PendampinganResource($p))->resolve())->values()->all(),
                'permintaan_belum_terhubung' => $data['ambang']['permintaan_belum_terhubung']->map(fn ($p) => (new PendampinganResource($p))->resolve())->values()->all(),
                'rencana_draf' => $data['ambang']['rencana_draf']->map(fn ($p) => (new PendampinganResource($p))->resolve())->values()->all(),
                'tanpa_sesi' => $data['ambang']['tanpa_sesi']->map(fn ($p) => (new PendampinganResource($p))->resolve())->values()->all(),
                'asesmen_awal_terlambat' => $data['ambang']['asesmen_awal_terlambat']->map(fn ($p) => (new PendampinganResource($p))->resolve())->values()->all(),
                'asesmen_akhir_terlambat' => $data['ambang']['asesmen_akhir_terlambat']->map(fn ($p) => (new PendampinganResource($p))->resolve())->values()->all(),
                'rujukan_menunggu' => $data['ambang']['rujukan_menunggu']->map(fn ($r) => [
                    'id' => $r->id,
                    'status' => $r->status,
                    'kader' => $r->pendampingan?->kader ? ['id' => $r->pendampingan->kader->id, 'nama' => $r->pendampingan->kader->name] : null,
                    'minat' => $r->pendampingan?->minat ? ['id' => $r->pendampingan->minat->id, 'nama' => $r->pendampingan->minat->nama] : null,
                    'mentor' => $r->mentor ? ['id' => $r->mentor->id, 'nama' => $r->mentor->name] : null,
                    'created_at' => $r->created_at?->toIso8601String(),
                ])->values()->all(),
                'akun_dorman' => $data['ambang']['akun_dorman']->map(fn ($u) => [
                    'id' => $u->id,
                    'name' => $u->name,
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
                ['jenis' => 'pendampingan', 'judul' => 'Pendampingan pada periode', 'jumlah' => $data['pendampingan_total']],
                ['jenis' => 'rujukan', 'judul' => 'Rujukan Mentor pada periode', 'jumlah' => $data['rujukan_total']],
                ['jenis' => 'kader_aktif', 'judul' => 'Kader aktif', 'jumlah' => $data['kader_aktif']],
                ['jenis' => 'kader_terdaftar', 'judul' => 'Kader terdaftar', 'jumlah' => $data['kader_terdaftar']],
            ],
        ]]);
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
            $buat('BO-001', 'Rencana disetujui ≤14 hari', $bo['bo001']),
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
