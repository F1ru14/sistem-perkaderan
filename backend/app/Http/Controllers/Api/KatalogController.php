<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MinatResource;
use App\Models\Minat;

class KatalogController extends Controller
{
    public function minat()
    {
        $minat = Minat::where('status', 'aktif')
            ->with('kompetensi')
            ->orderByRaw("FIELD(rumpun, 'entrepreneur','politisi','akademisi','pengabdi_persyarikatan')")
            ->orderBy('nama')
            ->get();

        return response()->json([
            'data' => MinatResource::collection($minat)->resolve(),
        ]);
    }
}
