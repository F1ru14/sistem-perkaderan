<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PenugasanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pendampingan_id' => $this->pendampingan_id,
            'slot' => $this->slot,
            'judul' => $this->judul,
            'instruksi' => $this->instruksi,
            'hasil_diharapkan' => $this->hasil_diharapkan,
            'tenggat' => $this->tenggat?->toDateString(),
            'status' => $this->status,
            'catatan_kader' => $this->catatan_kader,
            'tautan_bukti' => $this->tautan_bukti,
            'dikumpulkan_pada' => $this->dikumpulkan_pada?->toIso8601String(),
            'umpan_balik' => $this->umpan_balik,
            'ditinjau_pada' => $this->ditinjau_pada?->toIso8601String(),
            'ditinjau_oleh' => $this->ditinjau_oleh ? [
                'id' => $this->ditinjau_oleh,
                'nama' => $this->relationLoaded('peninjau') ? $this->peninjau?->name : null,
            ] : null,
            'dibuat_oleh' => $this->dibuat_oleh,
            'lewat_tenggat' => $this->lewatTenggat(),
            'riwayat' => $this->whenLoaded('riwayat', fn () => $this->riwayat->map(fn ($r) => [
                'id' => $r->id,
                'jenis' => $r->jenis,
                'nilai_lama' => $r->nilai_lama,
                'nilai_baru' => $r->nilai_baru,
                'aktor_id' => $r->aktor_id,
                'aktor' => $r->relationLoaded('aktor') ? $r->aktor?->name : null,
                'created_at' => $r->created_at?->toIso8601String(),
            ])->values()->all()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
