<?php

namespace App\Http\Resources;

use App\Models\Minat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MinatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'deskripsi' => $this->deskripsi,
            'rumpun' => $this->rumpun,
            'rumpun_label' => Minat::RUMPUN[$this->rumpun] ?? $this->rumpun,
            'kompetensi' => $this->whenLoaded('kompetensi', fn () => $this->kompetensi->map(fn ($k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'urutan' => $k->urutan,
            ])->values()->all()),
        ];
    }
}
