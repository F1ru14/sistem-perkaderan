<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TujuanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rencana_id' => $this->rencana_id,
            'judul' => $this->judul,
            'indikator_keberhasilan' => $this->indikator_keberhasilan,
            'tanggal_target' => $this->tanggal_target?->toDateString(),
            'status' => $this->status,
            'riwayat' => $this->whenLoaded('riwayat', fn () => $this->riwayat->map(fn ($r) => [
                'id' => $r->id,
                'jenis' => $r->jenis,
                'nilai_lama' => $r->nilai_lama,
                'nilai_baru' => $r->nilai_baru,
                'alasan' => $r->alasan,
                'aktor_id' => $r->aktor_id,
                'created_at' => $r->created_at?->toIso8601String(),
            ])->values()->all()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
