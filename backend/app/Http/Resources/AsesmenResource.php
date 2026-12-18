<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AsesmenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pendampingan_id' => $this->pendampingan_id,
            'jenis' => $this->jenis,
            'komentar' => $this->komentar,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'locked_at' => $this->locked_at?->toIso8601String(),
            'locked' => $this->isLocked(),
            'editable_until' => $this->submitted_at?->copy()->addDays(7)->toIso8601String(),
            'skor' => $this->skor->map(fn ($s) => [
                'kompetensi_id' => $s->kompetensi_id,
                'kompetensi_nama' => $s->relationLoaded('kompetensi') ? $s->kompetensi?->nama : null,
                'skor' => (int) $s->skor,
            ])->values()->all(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
