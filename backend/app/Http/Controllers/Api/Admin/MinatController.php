<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\MinatAdminResource;
use App\Models\Kompetensi;
use App\Models\Minat;
use App\Models\Pendampingan;
use App\Models\RujukanMentor;
use App\Services\AuditService;
use App\Services\PencocokanService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MinatController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private PencocokanService $pencocokan,
    ) {}

    public function index()
    {
        $minat = Minat::with(['kompetensi', 'mentors' => fn ($q) => $q->where('users.status', 'aktif')])
            ->withCount(['siklusMinat', 'kaderMinat'])
            ->orderByRaw("FIELD(rumpun, 'entrepreneur','politisi','akademisi','pengabdi_persyarikatan')")
            ->orderBy('nama')
            ->get();

        return response()->json(['data' => MinatAdminResource::collection($minat)->resolve()]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $minat = $this->pencocokan->transaksiDenganKunci(function () use ($data, $request) {
            if (($data['status'] ?? 'nonaktif') === 'aktif' && ! $this->pencocokan->adaMentorAktifUntukRumpun($data['rumpun'])) {
                throw ValidationException::withMessages([
                    'status' => 'Tambahkan sedikitnya satu Mentor aktif yang mencakup rumpun minat ini.',
                ]);
            }
            $minat = Minat::create([
                'nama' => $data['nama'],
                'deskripsi' => $data['deskripsi'],
                'rumpun' => $data['rumpun'],
                'status' => $data['status'] ?? 'nonaktif',
            ]);
            foreach ($data['kompetensi'] as $i => $k) {
                Kompetensi::create([
                    'minat_id' => $minat->id,
                    'nama' => $k['nama'],
                    'urutan' => $k['urutan'] ?? ($i + 1),
                ]);
            }
            $this->audit->catat($request->user(), 'buat_minat', 'minat', $minat->id, null, [
                'nama' => $minat->nama,
                'rumpun' => $minat->rumpun,
                'kompetensi' => collect($data['kompetensi'])->pluck('nama')->all(),
            ]);

            return $minat;
        });

        return response()->json(['data' => $this->muat($minat)], 201);
    }

    public function update(Request $request, Minat $minat)
    {
        $data = $this->validasi($request, $minat);
        $minat = $this->pencocokan->transaksiDenganKunci(function () use ($minat, $data, $request) {
            $segar = Minat::whereKey($minat->id)->lockForUpdate()->firstOrFail();
            $segar->load('kompetensi');
            $statusBaru = $data['status'] ?? $segar->status;
            $rumpunBaru = $data['rumpun'] ?? $segar->rumpun;
            $kompetensiBaru = $data['kompetensi'] ?? null;

            if ($rumpunBaru !== $segar->rumpun
                && $this->pencocokan->adaMentorAktifDenganMinat($segar->id)
                && ! $this->pencocokan->adaMentorAktifUntukRumpun($segar->rumpun, null, $segar->id)) {
                $label = Minat::RUMPUN[$segar->rumpun] ?? $segar->rumpun;
                throw ValidationException::withMessages([
                    'rumpun' => "Rumpun {$label} wajib memiliki sedikitnya satu Mentor aktif. Tambahkan Mentor pengganti sebelum memindahkan minat ini.",
                ]);
            }

            if ($rumpunBaru !== $segar->rumpun) {
                $pendampinganTerdampak = Pendampingan::where('status', 'aktif')
                    ->whereHas('kaderMinat', fn ($q) => $q->where('minat_id', $segar->id))
                    ->with(['fasilitator.facilitatorProfile'])
                    ->get();
                foreach ($pendampinganTerdampak as $pendampingan) {
                    $fasilitator = $pendampingan->fasilitator;
                    $cakupan = $fasilitator?->facilitatorProfile?->rumpun ?? [];
                    if (! $fasilitator?->isActive() || ! in_array($rumpunBaru, $cakupan, true)) {
                        $label = Minat::RUMPUN[$rumpunBaru] ?? $rumpunBaru;
                        throw ValidationException::withMessages([
                            'rumpun' => "Minat masih dipakai pendampingan aktif Kader yang Fasilitatornya belum mencakup rumpun {$label}. Alihkan atau akhiri pendampingan terlebih dahulu.",
                        ]);
                    }
                }

                $rujukanTerdampak = RujukanMentor::whereIn('status', ['menunggu', 'diterima'])
                    ->whereHas('siklusMinat', fn ($q) => $q->where('minat_id', $segar->id))
                    ->with(['mentor.minatMentor'])
                    ->get();
                foreach ($rujukanTerdampak as $rujukan) {
                    $mentor = $rujukan->mentor;
                    $mencakup = $mentor?->isActive() && $mentor->minatMentor->contains(
                        fn ($m) => $m->id === $segar->id || $m->rumpun === $rumpunBaru
                    );
                    if (! $mencakup) {
                        $label = Minat::RUMPUN[$rumpunBaru] ?? $rumpunBaru;
                        throw ValidationException::withMessages([
                            'rumpun' => "Minat masih dipakai rujukan Mentor aktif yang belum mencakup rumpun {$label}. Selesaikan atau batalkan rujukan terlebih dahulu.",
                        ]);
                    }
                }
            }

            if ($statusBaru === 'aktif') {
                $jumlahKompetensi = $kompetensiBaru ? count($kompetensiBaru) : $segar->kompetensi->count();
                if ($jumlahKompetensi < 3 || $jumlahKompetensi > 5) {
                    throw ValidationException::withMessages(['kompetensi' => 'Minat harus memiliki 3–5 kompetensi.']);
                }
                $adaMentorTarget = $this->pencocokan->adaMentorAktifUntukRumpun($rumpunBaru)
                    || ($rumpunBaru !== $segar->rumpun && $this->pencocokan->adaMentorAktifDenganMinat($segar->id));
                if (! $adaMentorTarget) {
                    $label = Minat::RUMPUN[$rumpunBaru] ?? $rumpunBaru;
                    throw ValidationException::withMessages([
                        'status' => "Tambahkan sedikitnya satu Mentor aktif yang mencakup rumpun {$label}.",
                    ]);
                }
            }

            $punyaSiklus = $segar->siklusMinat()->exists();
            if ($kompetensiBaru !== null && $punyaSiklus) {
                $lama = $segar->kompetensi->pluck('nama')->sort()->values()->all();
                $baru = collect($kompetensiBaru)->pluck('nama')->sort()->values()->all();
                if ($lama !== $baru) {
                    throw ValidationException::withMessages([
                        'kompetensi' => 'Daftar kompetensi tidak dapat ditambah/dihapus setelah minat memiliki siklus minat.',
                    ]);
                }
            }

            $sebelum = [
                'nama' => $segar->nama,
                'deskripsi' => $segar->deskripsi,
                'rumpun' => $segar->rumpun,
                'status' => $segar->status,
                'kompetensi' => $segar->kompetensi->pluck('nama')->all(),
            ];
            $segar->update([
                'nama' => $data['nama'] ?? $segar->nama,
                'deskripsi' => $data['deskripsi'] ?? $segar->deskripsi,
                'rumpun' => $rumpunBaru,
                'status' => $statusBaru,
            ]);
            if ($kompetensiBaru !== null) {
                $existing = $segar->kompetensi->keyBy('nama');
                foreach ($kompetensiBaru as $i => $k) {
                    $urutan = $k['urutan'] ?? ($i + 1);
                    if ($existing->has($k['nama'])) {
                        $existing[$k['nama']]->update(['urutan' => $urutan]);
                    } else {
                        Kompetensi::create(['minat_id' => $segar->id, 'nama' => $k['nama'], 'urutan' => $urutan]);
                    }
                }
                $namaBaru = collect($kompetensiBaru)->pluck('nama')->all();
                foreach ($existing as $nama => $komp) {
                    if (! in_array($nama, $namaBaru, true)) {
                        $komp->delete();
                    }
                }
            }
            $this->audit->catat($request->user(), 'sunting_minat', 'minat', $segar->id, $sebelum, [
                'nama' => $segar->nama,
                'deskripsi' => $segar->deskripsi,
                'rumpun' => $segar->rumpun,
                'status' => $segar->status,
                'kompetensi' => $segar->kompetensi()->pluck('nama')->all(),
            ]);

            return $segar;
        });

        return response()->json(['data' => $this->muat($minat->fresh())]);
    }

    private function muat(Minat $minat): array
    {
        $minat = Minat::with(['kompetensi', 'mentors' => fn ($q) => $q->where('users.status', 'aktif')])
            ->withCount(['siklusMinat', 'kaderMinat'])
            ->findOrFail($minat->id);

        return (new MinatAdminResource($minat))->resolve();
    }

    private function validasi(Request $request, ?Minat $minat = null): array
    {
        if ($request->exists('nama')) {
            $request->merge(['nama' => trim((string) $request->nama)]);
        }
        if ($request->exists('deskripsi')) {
            $request->merge(['deskripsi' => trim((string) $request->deskripsi)]);
        }
        $wajib = $minat === null ? 'required' : 'sometimes';
        $data = $request->validate([
            'nama' => [$wajib, 'string', 'min:3', 'max:100', Rule::unique('minat', 'nama')->ignore($minat?->id)],
            'deskripsi' => [$wajib, 'string', 'min:10', 'max:500'],
            'rumpun' => [$wajib, Rule::in(array_keys(Minat::RUMPUN))],
            'status' => ['sometimes', Rule::in(['aktif', 'nonaktif'])],
            'kompetensi' => [$wajib, 'array', 'min:3', 'max:5'],
            'kompetensi.*.nama' => ['required', 'string', 'min:3', 'max:120', 'distinct'],
            'kompetensi.*.urutan' => ['nullable', 'integer', 'min:1', 'max:5'],
        ], [
            'nama.required' => 'Nama minat wajib diisi (3–100 karakter) dan belum digunakan.',
            'nama.min' => 'Nama minat wajib diisi (3–100 karakter) dan belum digunakan.',
            'nama.max' => 'Nama minat wajib diisi (3–100 karakter) dan belum digunakan.',
            'nama.unique' => 'Nama minat wajib diisi (3–100 karakter) dan belum digunakan.',
            'deskripsi.required' => 'Deskripsi minat wajib diisi (10–500 karakter).',
            'deskripsi.min' => 'Deskripsi minat wajib diisi (10–500 karakter).',
            'deskripsi.max' => 'Deskripsi minat wajib diisi (10–500 karakter).',
            'rumpun.required' => 'Pilih salah satu rumpun yang tersedia.',
            'rumpun.in' => 'Pilih salah satu rumpun yang tersedia.',
            'status.in' => 'Status minat tidak valid.',
            'kompetensi.required' => 'Minat harus memiliki 3–5 kompetensi.',
            'kompetensi.array' => 'Minat harus memiliki 3–5 kompetensi.',
            'kompetensi.min' => 'Minat harus memiliki 3–5 kompetensi.',
            'kompetensi.max' => 'Minat harus memiliki 3–5 kompetensi.',
            'kompetensi.*.nama.required' => 'Minat harus memiliki 3–5 kompetensi.',
            'kompetensi.*.nama.min' => 'Minat harus memiliki 3–5 kompetensi.',
            'kompetensi.*.nama.max' => 'Minat harus memiliki 3–5 kompetensi.',
            'kompetensi.*.nama.distinct' => 'Minat harus memiliki 3–5 kompetensi.',
        ]);

        return $data;
    }
}
