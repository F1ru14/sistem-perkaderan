<?php

namespace App\Services;

use App\Models\CatatanAudit;
use App\Models\User;

class AuditService
{
    public function catat(
        ?User $aktor,
        string $aksi,
        string $entitasJenis,
        ?string $entitasId = null,
        ?array $sebelum = null,
        ?array $sesudah = null,
    ): void {
        CatatanAudit::create([
            'aktor_id' => $aktor?->id,
            'aksi' => $aksi,
            'entitas_jenis' => $entitasJenis,
            'entitas_id' => $entitasId,
            'data_sebelum' => $this->bersihkan($sebelum),
            'data_sesudah' => $this->bersihkan($sesudah),
        ]);
    }

    private function bersihkan(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        foreach (['password', 'kata_sandi', 'kata_sandi_sementara', 'remember_token'] as $kunci) {
            unset($data[$kunci]);
        }

        return $data;
    }
}
