<?php

namespace App\Services;

use App\Models\PeristiwaAnalitik;
use App\Models\User;
use Throwable;

class AnalitikService
{
    public function catat(string $nama, ?User $aktor, array $properti): void
    {
        try {
            PeristiwaAnalitik::create([
                'nama' => $nama,
                'aktor_id' => $aktor?->id,
                'properti' => $properti,
            ]);
        } catch (Throwable) {
            // Peristiwa analitik bersifat pelengkap; kegagalan tidak membatalkan aksi utama.
        }
    }
}
