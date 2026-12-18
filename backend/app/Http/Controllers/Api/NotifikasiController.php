<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\NotifikasiResource;
use App\Models\Notifikasi;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $paginator = Notifikasi::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate((int) ($data['per_page'] ?? 20));

        return response()->json([
            'data' => $paginator->getCollection()->map(fn ($n) => (new NotifikasiResource($n))->resolve())->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function ringkasan(Request $request)
    {
        $jumlah = Notifikasi::where('user_id', $request->user()->id)->whereNull('dibaca_pada')->count();

        return response()->json(['data' => ['belum_dibaca' => $jumlah]]);
    }

    public function baca(Request $request, Notifikasi $notifikasi)
    {
        if ($notifikasi->user_id !== $request->user()->id) {
            throw new ApiException(403, 'FORBIDDEN', 'Anda tidak berwenang mengakses notifikasi ini.');
        }
        if ($notifikasi->dibaca_pada === null) {
            $notifikasi->update(['dibaca_pada' => now()]);
        }
        $jumlah = Notifikasi::where('user_id', $request->user()->id)->whereNull('dibaca_pada')->count();

        return response()->json(['data' => ['belum_dibaca' => $jumlah]]);
    }

    public function bacaSemua(Request $request)
    {
        Notifikasi::where('user_id', $request->user()->id)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);
        $jumlah = Notifikasi::where('user_id', $request->user()->id)->whereNull('dibaca_pada')->count();

        return response()->json(['data' => ['belum_dibaca' => $jumlah]]);
    }
}
