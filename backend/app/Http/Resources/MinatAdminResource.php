<?php

namespace App\Http\Resources;

use App\Models\Minat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MinatAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'deskripsi' => $this->deskripsi,
            'rumpun' => $this->rumpun,
            'rumpun_label' => Minat::RUMPUN[$this->rumpun] ?? $this->rumpun,
            'status' => $this->status,
            'kompetensi' => $this->kompetensi->map(fn ($k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'urutan' => $k->urutan,
            ])->values()->all(),
            'mentor_aktif_count' => $this->mentors->count(),
            'siklus_minat_count' => (int) ($this->siklus_minat_count ?? 0),
            'kader_minat_count' => (int) ($this->kader_minat_count ?? 0),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
