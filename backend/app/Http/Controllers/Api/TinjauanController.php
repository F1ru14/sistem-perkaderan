<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SiklusMinatResource;
use App\Models\SiklusMinat;
use App\Services\AsesmenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TinjauanController extends Controller
{
    public function __construct(private AsesmenService $asesmen) {}

    public function buka(Request $request, SiklusMinat $siklus)
    {
        $siklus->load('pendampingan');
        Gate::authorize('tinjauan', $siklus->pendampingan);
        $hasil = $this->asesmen->bukaTinjauan($siklus, $request->user());
        $hasil->load(['minat.kompetensi', 'asesmen.skor', 'rujukan.mentor', 'rujukan.catatanPertemuan', 'rujukan.riwayat', 'rujukan.refleksi']);

        return response()->json(['data' => (new SiklusMinatResource($hasil, $request->user()->role))->resolve()]);
    }

    public function tutup(Request $request, SiklusMinat $siklus)
    {
        $siklus->load('pendampingan');
        Gate::authorize('tinjauan', $siklus->pendampingan);
        $data = $request->validate([
            'komentar_tinjauan' => ['required', 'string', 'min:5', 'max:500'],
            'konfirmasi_tanpa_asesmen_akhir' => ['nullable', 'boolean'],
        ], [
            'komentar_tinjauan.required' => 'Komentar tinjauan wajib diisi (5–500 karakter).',
            'komentar_tinjauan.min' => 'Komentar tinjauan wajib diisi (5–500 karakter).',
            'komentar_tinjauan.max' => 'Komentar tinjauan wajib diisi (5–500 karakter).',
        ]);
        $hasil = $this->asesmen->tutupTinjauan(
            $siklus,
            $request->user(),
            $data['komentar_tinjauan'],
            $request->boolean('konfirmasi_tanpa_asesmen_akhir'),
        );
        $hasil->load(['minat.kompetensi', 'asesmen.skor', 'rujukan.mentor', 'rujukan.catatanPertemuan', 'rujukan.riwayat', 'rujukan.refleksi']);
        $extra = ['perbandingan' => $this->asesmen->perbandingan($hasil)];

        return response()->json(['data' => (new SiklusMinatResource($hasil, $request->user()->role, $extra))->resolve()]);
    }
}
