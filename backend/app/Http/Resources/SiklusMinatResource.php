<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SiklusMinatResource extends JsonResource
{
    /** @param array<string, mixed> $extra */
    public function __construct($resource, public string $viewerRole = 'kader', public array $extra = [])
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $asesmen = $this->relationLoaded('asesmen') ? $this->asesmen->keyBy('jenis') : collect();
        $rujukan = $this->relationLoaded('rujukan')
            ? $this->rujukan->map(function ($r) {
                $r->setRelation('siklusMinat', $this->resource);

                return (new RujukanResource($r, $this->viewerRole))->resolve();
            })->values()->all()
            : [];

        $data = [
            'id' => $this->id,
            'pendampingan_id' => $this->pendampingan_id,
            'kader_id' => $this->kader_id,
            'kader_minat_id' => $this->kader_minat_id,
            'minat_id' => $this->minat_id,
            'minat' => $this->minat ? (new MinatResource($this->minat))->resolve() : null,
            'status' => $this->status,
            'active_at' => $this->active_at?->toIso8601String(),
            'review_opened_at' => $this->review_opened_at?->toIso8601String(),
            'review_comment' => $this->review_comment,
            'review_closed_at' => $this->review_closed_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'closed_by' => $this->closed_by,
            'asesmen' => [
                'awal' => $asesmen->has('awal') ? (new AsesmenResource($asesmen['awal']))->resolve() : null,
                'akhir' => $asesmen->has('akhir') ? (new AsesmenResource($asesmen['akhir']))->resolve() : null,
                'perbandingan' => $this->extra['perbandingan'] ?? null,
            ],
            'rujukan' => $rujukan,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];

        if (array_key_exists('mentor_tersedia', $this->extra)) {
            $data['mentor_tersedia'] = $this->extra['mentor_tersedia'];
        }
        if (array_key_exists('langkah_berikutnya', $this->extra)) {
            $data['langkah_berikutnya'] = $this->extra['langkah_berikutnya'];
        }

        return $data;
    }
}
