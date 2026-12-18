<?php

namespace App\Http\Resources;

use App\Models\Minat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MinatRingkasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'rumpun' => $this->rumpun,
            'rumpun_label' => Minat::RUMPUN[$this->rumpun] ?? $this->rumpun,
        ];
    }
}
