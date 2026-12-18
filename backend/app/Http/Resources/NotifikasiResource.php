<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotifikasiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'jenis' => $this->jenis,
            'judul' => $this->judul,
            'pesan' => $this->pesan,
            'entitas_jenis' => $this->entitas_jenis,
            'entitas_id' => $this->entitas_id,
            'dibaca_pada' => $this->dibaca_pada?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
