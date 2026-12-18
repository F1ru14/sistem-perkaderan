<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SesiResource;
use App\Models\CatatanSesi;
use App\Models\Pendampingan;
use App\Services\SesiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SesiController extends Controller
{
    public function __construct(private SesiService $sesi) {}

    public function store(Request $request, Pendampingan $pendampingan)
    {
        Gate::authorize('kelolaFasilitator', $pendampingan);
        $data = $this->validasi($request);
        $sesi = $this->sesi->catat($pendampingan, $request->user(), $data);
        $sesi->load(['fasilitator', 'refleksi']);

        return response()->json(['data' => (new SesiResource($sesi))->resolve()], 201);
    }

    public function update(Request $request, CatatanSesi $sesi)
    {
        $sesi->load('pendampingan');
        Gate::authorize('kelolaFasilitator', $sesi->pendampingan);
        $data = $request->validate([
            'tanggal_sesi' => ['sometimes', 'date_format:Y-m-d'],
            'moda' => ['sometimes', 'in:luring,daring'],
            'topik' => ['sometimes', 'string', 'min:3', 'max:150'],
            'catatan_pembahasan' => ['sometimes', 'string', 'min:10', 'max:3000'],
            'tindak_lanjut' => ['nullable', 'string', 'max:1000'],
            'tanggal_sesi_berikutnya' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'tanggal_sesi.date_format' => 'Tanggal sesi tidak boleh di masa depan.',
            'moda.in' => 'Moda sesi tidak valid.',
            'topik.min' => 'Topik wajib diisi (3–150 karakter).',
            'topik.max' => 'Topik wajib diisi (3–150 karakter).',
            'catatan_pembahasan.min' => 'Catatan pembahasan wajib diisi (10–3000 karakter).',
            'catatan_pembahasan.max' => 'Catatan pembahasan wajib diisi (10–3000 karakter).',
            'tindak_lanjut.max' => 'Tindak lanjut maksimal 1000 karakter.',
            'tanggal_sesi_berikutnya.date_format' => 'Tanggal sesi berikutnya harus di masa depan.',
        ]);
        $gabungan = [
            'tanggal_sesi' => $data['tanggal_sesi'] ?? $sesi->tanggal_sesi->toDateString(),
            'moda' => $data['moda'] ?? $sesi->moda,
            'topik' => $data['topik'] ?? $sesi->topik,
            'catatan_pembahasan' => $data['catatan_pembahasan'] ?? $sesi->catatan_pembahasan,
            'tindak_lanjut' => $request->exists('tindak_lanjut') ? ($data['tindak_lanjut'] ?? null) : $sesi->tindak_lanjut,
            'tanggal_sesi_berikutnya' => $request->exists('tanggal_sesi_berikutnya')
                ? ($data['tanggal_sesi_berikutnya'] ?? null)
                : $sesi->tanggal_sesi_berikutnya?->toDateString(),
        ];
        $hasil = $this->sesi->sunting($sesi, $request->user(), $gabungan);
        $hasil->load(['fasilitator', 'refleksi']);

        return response()->json(['data' => (new SesiResource($hasil))->resolve()]);
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'tanggal_sesi' => ['required', 'date_format:Y-m-d'],
            'moda' => ['required', 'in:luring,daring'],
            'topik' => ['required', 'string', 'min:3', 'max:150'],
            'catatan_pembahasan' => ['required', 'string', 'min:10', 'max:3000'],
            'tindak_lanjut' => ['nullable', 'string', 'max:1000'],
            'tanggal_sesi_berikutnya' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'tanggal_sesi.required' => 'Tanggal sesi tidak boleh di masa depan.',
            'tanggal_sesi.date_format' => 'Tanggal sesi tidak boleh di masa depan.',
            'moda.required' => 'Moda sesi tidak valid.',
            'moda.in' => 'Moda sesi tidak valid.',
            'topik.required' => 'Topik wajib diisi (3–150 karakter).',
            'topik.min' => 'Topik wajib diisi (3–150 karakter).',
            'topik.max' => 'Topik wajib diisi (3–150 karakter).',
            'catatan_pembahasan.required' => 'Catatan pembahasan wajib diisi (10–3000 karakter).',
            'catatan_pembahasan.min' => 'Catatan pembahasan wajib diisi (10–3000 karakter).',
            'catatan_pembahasan.max' => 'Catatan pembahasan wajib diisi (10–3000 karakter).',
            'tindak_lanjut.max' => 'Tindak lanjut maksimal 1000 karakter.',
            'tanggal_sesi_berikutnya.date_format' => 'Tanggal sesi berikutnya harus di masa depan.',
        ]);
    }
}
