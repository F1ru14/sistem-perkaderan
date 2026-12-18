<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pendampingan;
use App\Services\AsesmenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TinjauanController extends Controller
{
    public function __construct(private AsesmenService $asesmen) {}

    public function buka(Request $request, Pendampingan $pendampingan)
    {
        Gate::authorize('tinjauan', $pendampingan);
        $p = $this->asesmen->bukaTinjauan($pendampingan, $request->user());

        return response()->json(['data' => app(PendampinganController::class)->detailData($p, $request->user())]);
    }

    public function tutup(Request $request, Pendampingan $pendampingan)
    {
        Gate::authorize('tinjauan', $pendampingan);
        $data = $request->validate([
            'komentar_tinjauan' => ['required', 'string', 'min:5', 'max:500'],
            'konfirmasi_tanpa_asesmen_akhir' => ['nullable', 'boolean'],
        ], [
            'komentar_tinjauan.required' => 'Komentar tinjauan wajib diisi (5–500 karakter).',
            'komentar_tinjauan.min' => 'Komentar tinjauan wajib diisi (5–500 karakter).',
            'komentar_tinjauan.max' => 'Komentar tinjauan wajib diisi (5–500 karakter).',
        ]);
        $p = $this->asesmen->tutupTinjauan(
            $pendampingan,
            $request->user(),
            $data['komentar_tinjauan'],
            $request->boolean('konfirmasi_tanpa_asesmen_akhir'),
        );

        return response()->json(['data' => app(PendampinganController::class)->detailData($p, $request->user())]);
    }
}
