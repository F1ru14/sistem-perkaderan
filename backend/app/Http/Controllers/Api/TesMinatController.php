<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TesMinatService;
use Illuminate\Http\Request;

class TesMinatController extends Controller
{
    public function __construct(private TesMinatService $tesMinat) {}

    public function index(Request $request)
    {
        $this->pastikanBiodataLengkap($request->user());

        return response()->json([
            'data' => ['soal' => $this->tesMinat->daftarSoal()],
        ]);
    }

    public function store(Request $request)
    {
        $kader = $request->user();
        $this->pastikanBiodataLengkap($kader);
        $this->tesMinat->pastikanBelumTerkunci($kader);

        $data = $request->validate([
            'jawaban' => ['present', 'array'],
        ], [
            'jawaban.present' => 'Jawab semua soal Tes Minat sebelum mengirim.',
            'jawaban.array' => 'Jawaban Tes Minat tidak valid.',
        ]);

        $hasil = $this->tesMinat->kirim($kader, $data['jawaban']);

        return response()->json(['data' => $hasil], 201);
    }

    public function hasil(Request $request)
    {
        $kader = $request->user();
        $this->pastikanBiodataLengkap($kader);
        $payload = $this->tesMinat->hasilUntukKader($kader);
        if ($payload === null) {
            throw new ApiException(404, 'NOT_FOUND', 'Belum ada hasil Tes Minat.');
        }

        return response()->json(['data' => $payload]);
    }

    private function pastikanBiodataLengkap(User $kader): void
    {
        if (! $kader->kaderProfile) {
            throw new ApiException(403, 'ONBOARDING_REQUIRED', 'Lengkapi biodata terlebih dahulu sebelum mengerjakan Tes Minat.');
        }
    }
}
