<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KaderMinatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kader_id' => $this->kader_id,
            'minat_id' => $this->minat_id,
            'minat' => $this->minat ? (new MinatRingkasResource($this->minat))->resolve() : null,
            'motivasi' => $this->motivasi,
            'tujuan_awal' => $this->tujuan_awal ?? [],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
