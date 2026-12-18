<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PendampinganResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $asesmen = $this->relationLoaded('asesmen') ? $this->asesmen : collect();
        $rujukanTerbaru = $this->relationLoaded('rujukan') ? $this->rujukan->sortByDesc('created_at')->first() : null;
        $rencana = $this->relationLoaded('rencana') ? $this->rencana : null;

        return [
            'id' => $this->id,
            'kader' => $this->kader ? ['id' => $this->kader->id, 'nama' => $this->kader->name] : null,
            'fasilitator' => $this->fasilitator ? ['id' => $this->fasilitator->id, 'nama' => $this->fasilitator->name] : null,
            'minat' => $this->minat ? (new MinatRingkasResource($this->minat))->resolve() : null,
            'status' => $this->status,
            'motivasi' => $this->motivasi,
            'tujuan_awal' => $this->tujuanAwalList(),
            'alasan_penolakan' => $this->alasan_penolakan,
            'alasan_pembatalan' => $this->alasan_pembatalan,
            'alasan_pengakhiran' => $this->alasan_pengakhiran,
            'active_at' => $this->active_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'review_opened_at' => $this->review_opened_at?->toIso8601String(),
            'review_closed_at' => $this->review_closed_at?->toIso8601String(),
            'rencana_status' => $rencana?->status,
            'jumlah_tujuan' => $rencana ? $rencana->tujuan->count() : 0,
            'tujuan_tercapai' => $rencana ? $rencana->tujuan->where('status', 'tercapai')->count() : 0,
            'asesmen_awal_ada' => $asesmen->contains('jenis', 'awal'),
            'asesmen_akhir_ada' => $asesmen->contains('jenis', 'akhir'),
            'rujukan_terbaru' => $rujukanTerbaru ? [
                'id' => $rujukanTerbaru->id,
                'status' => $rujukanTerbaru->status,
                'mentor' => $rujukanTerbaru->mentor ? ['id' => $rujukanTerbaru->mentor->id, 'nama' => $rujukanTerbaru->mentor->name] : null,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
