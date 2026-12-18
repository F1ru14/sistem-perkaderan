<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\PendampinganController as ApiPendampinganController;
use App\Http\Controllers\Controller;
use App\Models\Pendampingan;
use App\Services\PencocokanService;
use Illuminate\Http\Request;

class PendampinganController extends Controller
{
    public function __construct(private PencocokanService $pencocokan) {}

    public function tugaskan(Request $request, Pendampingan $pendampingan)
    {
        $data = $request->validate([
            'fasilitator_id' => ['required', 'uuid'],
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ], [
            'fasilitator_id.required' => 'Fasilitator tidak memenuhi syarat.',
            'catatan_admin.max' => 'Catatan maksimal 500 karakter.',
        ]);
        $p = $this->pencocokan->tugaskan($pendampingan, $request->user(), $data['fasilitator_id'], $data['catatan_admin'] ?? null);

        return response()->json(['data' => app(ApiPendampinganController::class)->detailData($p, $request->user())]);
    }

    public function alihkan(Request $request, Pendampingan $pendampingan)
    {
        $data = $request->validate([
            'fasilitator_id' => ['required', 'uuid'],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'fasilitator_id.required' => 'Fasilitator tidak memenuhi syarat.',
            'alasan.required' => 'Alasan pengalihan wajib diisi (5–500 karakter).',
            'alasan.min' => 'Alasan pengalihan wajib diisi (5–500 karakter).',
            'alasan.max' => 'Alasan pengalihan wajib diisi (5–500 karakter).',
        ]);
        $p = $this->pencocokan->alihkan($pendampingan, $request->user(), $data['fasilitator_id'], $data['alasan']);

        return response()->json(['data' => app(ApiPendampinganController::class)->detailData($p, $request->user())]);
    }

    public function batalkan(Request $request, Pendampingan $pendampingan)
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi (5–500 karakter).',
            'alasan.min' => 'Alasan pembatalan wajib diisi (5–500 karakter).',
            'alasan.max' => 'Alasan pembatalan wajib diisi (5–500 karakter).',
        ]);
        $p = $this->pencocokan->batalkanAdmin($pendampingan, $request->user(), $data['alasan']);

        return response()->json(['data' => app(ApiPendampinganController::class)->detailData($p, $request->user())]);
    }

    public function akhiri(Request $request, Pendampingan $pendampingan)
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan pengakhiran wajib diisi (5–500 karakter).',
            'alasan.min' => 'Alasan pengakhiran wajib diisi (5–500 karakter).',
            'alasan.max' => 'Alasan pengakhiran wajib diisi (5–500 karakter).',
        ]);
        $p = $this->pencocokan->akhiri($pendampingan, $request->user(), $data['alasan']);

        return response()->json(['data' => app(ApiPendampinganController::class)->detailData($p, $request->user())]);
    }
}
