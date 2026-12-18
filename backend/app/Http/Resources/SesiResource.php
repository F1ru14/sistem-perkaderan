<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SesiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pendampingan_id' => $this->pendampingan_id,
            'fasilitator' => $this->fasilitator ? ['id' => $this->fasilitator->id, 'nama' => $this->fasilitator->name] : null,
            'tanggal_sesi' => $this->tanggal_sesi?->toDateString(),
            'moda' => $this->moda,
            'topik' => $this->topik,
            'catatan_pembahasan' => $this->catatan_pembahasan,
            'tindak_lanjut' => $this->tindak_lanjut,
            'tanggal_sesi_berikutnya' => $this->tanggal_sesi_berikutnya?->toDateString(),
            'disunting_pada' => $this->disunting_pada?->toIso8601String(),
            'refleksi' => $this->refleksi ? (new RefleksiSesiResource($this->refleksi))->resolve() : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
