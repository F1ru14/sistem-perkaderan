<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RefleksiRujukanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rujukan_id' => $this->rujukan_id,
            'kader_id' => $this->kader_id,
            'isi' => $this->isi,
            'rencana_aksi' => $this->rencana_aksi ?? [],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
