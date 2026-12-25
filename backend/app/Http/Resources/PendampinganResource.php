<?php

namespace App\Http\Resources;

use App\Services\TesMinatService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PendampinganResource extends JsonResource
{
    /** @param array<string, mixed> $extra */
    public function __construct($resource, public string $viewerRole = 'kader', public array $extra = [])
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $siapRujukan = $this->relationLoaded('kader')
            && $this->kader?->relationLoaded('kaderProfile')
            && (bool) $this->kader->kaderProfile?->siap_rujukan;

        $data = [
            'id' => $this->id,
            'kader' => $this->kader ? ['id' => $this->kader->id, 'nama' => $this->kader->name] : null,
            'fasilitator' => $this->fasilitator ? ['id' => $this->fasilitator->id, 'nama' => $this->fasilitator->name] : null,
            'status' => $this->status,
            'alasan_penolakan' => $this->alasan_penolakan,
            'alasan_pembatalan' => $this->alasan_pembatalan,
            'alasan_pengakhiran' => $this->alasan_pengakhiran,
            'active_at' => $this->active_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'siap_rujukan' => $siapRujukan,
            'kader_minat' => $this->relationLoaded('kaderMinat')
                ? $this->kaderMinat->map(fn ($km) => (new KaderMinatResource($km))->resolve())->values()->all()
                : [],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];

        if (in_array($this->viewerRole, ['kader', 'fasilitator', 'admin'], true) && $this->kader) {
            $data['tes_minat_hasil'] = app(TesMinatService::class)->hasilUntukKader($this->kader);
        }

        if ($this->relationLoaded('siklusMinat')) {
            $mentorMap = $this->extra['mentor_tersedia_map'] ?? [];
            $perbandinganMap = $this->extra['perbandingan_map'] ?? [];
            $langkahMap = $this->extra['langkah_map'] ?? [];
            $data['siklus_minat'] = $this->siklusMinat->map(function ($s) use ($mentorMap, $perbandinganMap, $langkahMap) {
                $extra = [];
                if (array_key_exists($s->id, $perbandinganMap)) {
                    $extra['perbandingan'] = $perbandinganMap[$s->id];
                }
                if (array_key_exists($s->id, $mentorMap)) {
                    $extra['mentor_tersedia'] = $mentorMap[$s->id];
                }
                if (array_key_exists($s->id, $langkahMap)) {
                    $extra['langkah_berikutnya'] = $langkahMap[$s->id];
                }

                return (new SiklusMinatResource($s, $this->viewerRole, $extra))->resolve();
            })->values()->all();
        }

        if ($this->relationLoaded('penugasan')) {
            $data['penugasan'] = $this->penugasan
                ->map(fn ($t) => (new PenugasanResource($t))->resolve())
                ->values()->all();
            $data['progres_penugasan'] = [
                'total' => $this->penugasan->count(),
                'diterima' => $this->penugasan->where('status', 'diterima')->count(),
                'dikumpulkan' => $this->penugasan->where('status', 'dikumpulkan')->count(),
                'revisi' => $this->penugasan->where('status', 'revisi')->count(),
                'diberikan' => $this->penugasan->where('status', 'diberikan')->count(),
            ];
        }

        foreach (['langkah_berikutnya', 'tanda', 'penugasan_ringkas'] as $kunci) {
            if (array_key_exists($kunci, $this->extra)) {
                $data[$kunci] = $this->extra[$kunci];
            }
        }

        return $data;
    }
}
