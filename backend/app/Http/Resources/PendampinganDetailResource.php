<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PendampinganDetailResource extends JsonResource
{
    /** @param array<string, mixed> $extra */
    public function __construct($resource, public string $viewerRole = 'kader', public array $extra = [])
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $data = (new PendampinganResource($this->resource, $this->viewerRole, $this->extra))->toArray($request);

        $data['kader']['email'] = $this->kader?->email;
        if ($data['fasilitator'] !== null) {
            $data['fasilitator']['email'] = $this->fasilitator?->email;
        }

        $data['riwayat'] = $this->riwayat->map(fn ($r) => [
            'id' => $r->id,
            'jenis' => $r->jenis,
            'status_asal' => $r->status_asal,
            'status_tujuan' => $r->status_tujuan,
            'fasilitator_asal' => $r->fasilitator_asal ? ['id' => $r->fasilitator_asal, 'nama' => $this->extra['aktor_map'][$r->fasilitator_asal] ?? null] : null,
            'fasilitator_tujuan' => $r->fasilitator_tujuan ? ['id' => $r->fasilitator_tujuan, 'nama' => $this->extra['aktor_map'][$r->fasilitator_tujuan] ?? null] : null,
            'aktor' => $r->aktor_id ? ['id' => $r->aktor_id, 'nama' => $this->extra['aktor_map'][$r->aktor_id] ?? null] : null,
            'alasan' => $r->alasan,
            'created_at' => $r->created_at?->toIso8601String(),
        ])->values()->all();

        $data['catatan_sesi'] = $this->catatanSesi
            ->map(fn ($s) => (new SesiResource($s))->resolve())
            ->values()->all();

        if (array_key_exists('fasilitator_tersedia', $this->extra)) {
            $data['fasilitator_tersedia'] = $this->extra['fasilitator_tersedia'];
        }

        return $data;
    }
}
