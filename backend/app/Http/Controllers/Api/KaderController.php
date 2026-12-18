<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\StateConflictException;
use App\Http\Controllers\Controller;
use App\Http\Resources\AsesmenResource;
use App\Http\Resources\PendampinganResource;
use App\Http\Resources\RefleksiRujukanResource;
use App\Http\Resources\RefleksiSesiResource;
use App\Models\Asesmen;
use App\Models\CatatanSesi;
use App\Models\Minat;
use App\Models\Pendampingan;
use App\Models\RujukanMentor;
use App\Services\AsesmenService;
use App\Services\PencocokanService;
use App\Services\RujukanService;
use App\Services\SesiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KaderController extends Controller
{
    public function __construct(private PencocokanService $pencocokan) {}

    public function fasilitatorTersedia(Request $request)
    {
        $data = $request->validate([
            'minat_ids' => ['required', 'array', 'min:1', 'max:3'],
            'minat_ids.*' => ['distinct', Rule::exists('minat', 'id')->where('status', 'aktif')],
        ], [
            'minat_ids.required' => 'Pilih 1–3 minat aktif tanpa duplikat.',
            'minat_ids.*.exists' => 'Pilih 1–3 minat aktif tanpa duplikat.',
            'minat_ids.*.distinct' => 'Pilih 1–3 minat aktif tanpa duplikat.',
        ]);

        $hasil = [];
        foreach ($data['minat_ids'] as $minatId) {
            $minat = Minat::findOrFail($minatId);
            $hasil[$minatId] = $this->pencocokan->kandidatMemenuhiSyarat($minat, $request->user()->id)
                ->map(fn ($u) => [
                    'id' => $u->id,
                    'nama' => $u->name,
                    'beban_aktif' => $this->pencocokan->bebanAktif($u->id),
                ])->values()->all();
        }

        return response()->json(['data' => $hasil]);
    }

    public function permintaanMinat(Request $request)
    {
        $kader = $request->user();
        $input = $request->validate([
            'minat' => ['required', 'array', 'min:1', 'max:3'],
            'minat.*.minat_id' => ['required', 'distinct', Rule::exists('minat', 'id')->where('status', 'aktif')],
            'minat.*.motivasi' => ['required', 'string', 'max:300'],
            'minat.*.tujuan_awal' => ['required', 'array', 'min:1', 'max:3'],
            'minat.*.tujuan_awal.*' => ['required', 'string', 'max:200'],
            'minat.*.fasilitator_id' => ['nullable', 'uuid'],
        ], [
            'minat.required' => 'Pilih 1–3 minat aktif tanpa duplikat.',
            'minat.min' => 'Pilih 1–3 minat aktif tanpa duplikat.',
            'minat.max' => 'Pilih 1–3 minat aktif tanpa duplikat.',
            'minat.*.minat_id.required' => 'Pilih 1–3 minat aktif tanpa duplikat.',
            'minat.*.minat_id.distinct' => 'Pilih 1–3 minat aktif tanpa duplikat.',
            'minat.*.minat_id.exists' => 'Pilih 1–3 minat aktif tanpa duplikat.',
            'minat.*.motivasi.required' => 'Motivasi wajib diisi (maks. 300 karakter).',
            'minat.*.motivasi.max' => 'Motivasi maksimal 300 karakter.',
            'minat.*.tujuan_awal.required' => 'Isi 1–3 tujuan awal; setiap tujuan maks. 200 karakter.',
            'minat.*.tujuan_awal.min' => 'Isi 1–3 tujuan awal; setiap tujuan maks. 200 karakter.',
            'minat.*.tujuan_awal.max' => 'Isi 1–3 tujuan awal; setiap tujuan maks. 200 karakter.',
            'minat.*.tujuan_awal.*.required' => 'Setiap tujuan awal wajib diisi (maks. 200 karakter).',
            'minat.*.tujuan_awal.*.max' => 'Setiap tujuan awal maksimal 200 karakter.',
        ]);

        $payload = [
            'minat_ids' => [],
            'motivasi' => [],
            'tujuan_awal' => [],
            'fasilitator_pilihan' => [],
        ];
        foreach ($input['minat'] as $item) {
            $id = $item['minat_id'];
            $payload['minat_ids'][] = $id;
            $payload['motivasi'][$id] = trim($item['motivasi']);
            $payload['tujuan_awal'][$id] = array_values(array_map(fn ($t) => trim((string) $t), $item['tujuan_awal']));
            $payload['fasilitator_pilihan'][$id] = $item['fasilitator_id'] ?? null;
        }

        try {
            $dibuat = $this->pencocokan->ajukanPermintaan($kader, $payload);
        } catch (ValidationException $e) {
            $mapped = [];
            foreach ($e->errors() as $key => $messages) {
                $kunci = str_starts_with($key, 'fasilitator_pilihan.') ? 'minat' : $key;
                $mapped[$kunci] = array_merge($mapped[$kunci] ?? [], $messages);
            }
            throw ValidationException::withMessages($mapped);
        }

        $dibuat->each(fn ($p) => $p->load(['minat', 'kader', 'fasilitator', 'rencana.tujuan', 'asesmen', 'rujukan.mentor']));

        return response()->json([
            'data' => $dibuat->map(fn ($p) => (new PendampinganResource($p))->resolve())->values()->all(),
        ], 201);
    }

    public function batalkan(Request $request, Pendampingan $pendampingan)
    {
        Gate::authorize('batalkanSebagaiKader', $pendampingan);
        $p = $this->pencocokan->batalkanKader($pendampingan, $request->user());
        $p->load(['minat', 'kader', 'fasilitator', 'rencana.tujuan', 'asesmen', 'rujukan.mentor']);

        return response()->json(['data' => (new PendampinganResource($p))->resolve()]);
    }

    public function refleksiSesi(Request $request, CatatanSesi $sesi)
    {
        $data = $request->validate([
            'isi' => ['required', 'string', 'max:500'],
        ], [
            'isi.required' => 'Refleksi wajib diisi.',
            'isi.max' => 'Refleksi maksimal 500 karakter.',
        ]);
        $refleksi = app(SesiService::class)->refleksi($sesi, $request->user(), $data['isi']);

        return response()->json(['data' => (new RefleksiSesiResource($refleksi))->resolve()]);
    }

    public function refleksiRujukan(Request $request, RujukanMentor $rujukan)
    {
        Gate::authorize('refleksiKader', $rujukan);
        $data = $request->validate([
            'isi' => ['required', 'string', 'max:500'],
        ], [
            'isi.required' => 'Refleksi hasil wajib diisi.',
            'isi.max' => 'Refleksi hasil maksimal 500 karakter.',
        ]);
        $refleksi = app(RujukanService::class)->refleksiKader($rujukan, $request->user(), $data['isi']);

        return response()->json(['data' => (new RefleksiRujukanResource($refleksi))->resolve()]);
    }

    public function storeAsesmen(Request $request, Pendampingan $pendampingan, string $jenis)
    {
        if (! in_array($jenis, ['awal', 'akhir'], true)) {
            abort(404);
        }
        if ($pendampingan->kader_id !== $request->user()->id) {
            abort(403, 'Anda tidak berwenang mengakses halaman ini.');
        }
        $data = $this->validasiAsesmen($request);
        $existing = Asesmen::where('pendampingan_id', $pendampingan->id)->where('jenis', $jenis)->first();
        if ($existing) {
            if ($existing->isLocked()) {
                throw new StateConflictException('Asesmen sudah terkunci dan tidak dapat disunting.', 'ASSESSMENT_LOCKED');
            }
            throw new StateConflictException('Asesmen sudah dikirim. Gunakan pembaruan asesmen.');
        }
        $asesmen = app(AsesmenService::class)->simpan(
            $pendampingan,
            $request->user(),
            $jenis,
            $this->petakanSkor($data['skor']),
            $data['komentar'] ?? null,
        );
        $asesmen->load('skor.kompetensi');

        return response()->json(['data' => (new AsesmenResource($asesmen))->resolve()], 201);
    }

    public function updateAsesmen(Request $request, Asesmen $asesmen)
    {
        $asesmen->load(['pendampingan', 'skor']);
        if ($asesmen->pendampingan->kader_id !== $request->user()->id) {
            abort(403, 'Anda tidak berwenang mengakses halaman ini.');
        }
        $data = $request->validate([
            'skor' => ['sometimes', 'array'],
            'skor.*.kompetensi_id' => ['required', 'uuid'],
            'skor.*.skor' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:500'],
        ], [
            'skor.*.skor.required' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'skor.*.skor.integer' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'skor.*.skor.between' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'komentar.max' => 'Komentar asesmen maksimal 500 karakter.',
        ]);
        $skor = isset($data['skor'])
            ? $this->petakanSkor($data['skor'])
            : $asesmen->skor->pluck('skor', 'kompetensi_id')->map(fn ($v) => (int) $v)->all();
        $komentar = $request->exists('komentar') ? ($data['komentar'] ?? null) : $asesmen->komentar;
        $hasil = app(AsesmenService::class)->simpan(
            $asesmen->pendampingan,
            $request->user(),
            $asesmen->jenis,
            $skor,
            $komentar,
        );
        $hasil->load('skor.kompetensi');

        return response()->json(['data' => (new AsesmenResource($hasil))->resolve()]);
    }

    /** @return array{skor: array<int, array{kompetensi_id: string, skor: int}>, komentar?: ?string} */
    private function validasiAsesmen(Request $request): array
    {
        return $request->validate([
            'skor' => ['required', 'array', 'min:1'],
            'skor.*.kompetensi_id' => ['required', 'uuid'],
            'skor.*.skor' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:500'],
        ], [
            'skor.required' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'skor.*.kompetensi_id.required' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'skor.*.skor.required' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'skor.*.skor.integer' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'skor.*.skor.between' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'komentar.max' => 'Komentar asesmen maksimal 500 karakter.',
        ]);
    }

    /** @param array<int, array{kompetensi_id: string, skor: int|string}> $skor */
    private function petakanSkor(array $skor): array
    {
        $hasil = [];
        foreach ($skor as $item) {
            $hasil[$item['kompetensi_id']] = (int) $item['skor'];
        }

        return $hasil;
    }
}
