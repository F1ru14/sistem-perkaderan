<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PenugasanResource;
use App\Models\Pendampingan;
use App\Models\PenugasanKader;
use App\Services\PenugasanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PenugasanController extends Controller
{
    public function __construct(private PenugasanService $penugasan) {}

    public function store(Request $request, Pendampingan $pendampingan)
    {
        Gate::authorize('kelolaFasilitator', $pendampingan);
        $data = $this->validasiTambah($request);
        $t = $this->penugasan->tambah($pendampingan, $request->user(), $data);
        $t->load(['riwayat.aktor', 'peninjau']);

        return response()->json([
            'data' => (new PenugasanResource($t))->resolve(),
        ], 201);
    }

    public function update(Request $request, PenugasanKader $penugasan)
    {
        $penugasan->load('pendampingan');
        Gate::authorize('kelolaFasilitator', $penugasan->pendampingan);
        $data = $request->validate([
            'judul' => ['sometimes', 'string', 'min:5', 'max:120'],
            'instruksi' => ['sometimes', 'string', 'min:10', 'max:1000'],
            'hasil_diharapkan' => ['sometimes', 'string', 'min:5', 'max:300'],
            'tenggat' => ['sometimes', 'date_format:Y-m-d'],
        ], [
            'judul.min' => 'Judul penugasan wajib diisi (5–120 karakter).',
            'judul.max' => 'Judul penugasan wajib diisi (5–120 karakter).',
            'instruksi.min' => 'Instruksi wajib diisi (10–1000 karakter).',
            'instruksi.max' => 'Instruksi wajib diisi (10–1000 karakter).',
            'hasil_diharapkan.min' => 'Hasil yang diharapkan wajib diisi (5–300 karakter).',
            'hasil_diharapkan.max' => 'Hasil yang diharapkan wajib diisi (5–300 karakter).',
            'tenggat.date_format' => 'Tenggat tidak boleh sebelum hari ini.',
        ]);
        $hasil = $this->penugasan->ubah($penugasan, $request->user(), $data);
        $hasil->load(['riwayat.aktor', 'peninjau']);

        return response()->json(['data' => (new PenugasanResource($hasil))->resolve()]);
    }

    public function destroy(Request $request, PenugasanKader $penugasan)
    {
        $penugasan->load('pendampingan');
        Gate::authorize('kelolaFasilitator', $penugasan->pendampingan);
        $this->penugasan->hapus($penugasan, $request->user());

        return response()->noContent();
    }

    public function kirim(Request $request, PenugasanKader $penugasan)
    {
        $penugasan->load('pendampingan');
        if ($penugasan->pendampingan->kader_id !== $request->user()->id) {
            abort(403, 'Anda tidak berwenang mengakses halaman ini.');
        }
        $data = $request->validate([
            'catatan_kader' => ['required', 'string', 'min:10', 'max:1000'],
            'tautan_bukti' => ['nullable', 'url:http,https', 'max:500'],
        ], [
            'catatan_kader.required' => 'Catatan hasil wajib diisi (10–1000 karakter).',
            'catatan_kader.min' => 'Catatan hasil wajib diisi (10–1000 karakter).',
            'catatan_kader.max' => 'Catatan hasil wajib diisi (10–1000 karakter).',
            'tautan_bukti.url' => 'Tautan bukti harus berupa URL http atau https yang valid (maks. 500 karakter).',
            'tautan_bukti.max' => 'Tautan bukti harus berupa URL http atau https yang valid (maks. 500 karakter).',
        ]);
        $hasil = $this->penugasan->kirim($penugasan, $request->user(), $data);
        $hasil->load(['riwayat.aktor', 'peninjau']);

        return response()->json(['data' => (new PenugasanResource($hasil))->resolve()]);
    }

    public function terima(Request $request, PenugasanKader $penugasan)
    {
        $penugasan->load('pendampingan');
        Gate::authorize('kelolaFasilitator', $penugasan->pendampingan);
        $hasil = $this->penugasan->terima($penugasan, $request->user());
        $hasil->load(['riwayat.aktor', 'peninjau']);

        return response()->json(['data' => (new PenugasanResource($hasil))->resolve()]);
    }

    public function mintaRevisi(Request $request, PenugasanKader $penugasan)
    {
        $penugasan->load('pendampingan');
        Gate::authorize('kelolaFasilitator', $penugasan->pendampingan);
        $data = $request->validate([
            'umpan_balik' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'umpan_balik.required' => 'Umpan balik revisi wajib diisi (5–500 karakter).',
            'umpan_balik.min' => 'Umpan balik revisi wajib diisi (5–500 karakter).',
            'umpan_balik.max' => 'Umpan balik revisi wajib diisi (5–500 karakter).',
        ]);
        $hasil = $this->penugasan->mintaRevisi($penugasan, $request->user(), $data['umpan_balik']);
        $hasil->load(['riwayat.aktor', 'peninjau']);

        return response()->json(['data' => (new PenugasanResource($hasil))->resolve()]);
    }

    private function validasiTambah(Request $request): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'min:5', 'max:120'],
            'instruksi' => ['required', 'string', 'min:10', 'max:1000'],
            'hasil_diharapkan' => ['required', 'string', 'min:5', 'max:300'],
            'tenggat' => ['required', 'date_format:Y-m-d'],
        ], [
            'judul.required' => 'Judul penugasan wajib diisi (5–120 karakter).',
            'judul.min' => 'Judul penugasan wajib diisi (5–120 karakter).',
            'judul.max' => 'Judul penugasan wajib diisi (5–120 karakter).',
            'instruksi.required' => 'Instruksi wajib diisi (10–1000 karakter).',
            'instruksi.min' => 'Instruksi wajib diisi (10–1000 karakter).',
            'instruksi.max' => 'Instruksi wajib diisi (10–1000 karakter).',
            'hasil_diharapkan.required' => 'Hasil yang diharapkan wajib diisi (5–300 karakter).',
            'hasil_diharapkan.min' => 'Hasil yang diharapkan wajib diisi (5–300 karakter).',
            'hasil_diharapkan.max' => 'Hasil yang diharapkan wajib diisi (5–300 karakter).',
            'tenggat.required' => 'Tenggat tidak boleh sebelum hari ini.',
            'tenggat.date_format' => 'Tenggat tidak boleh sebelum hari ini.',
        ]);

        return $data;
    }
}
