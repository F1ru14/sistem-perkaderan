<?php

namespace App\Services;

use App\Models\Notifikasi;

class NotifikasiQuery
{
    public static function belumDibaca(string $userId): int
    {
        return Notifikasi::where('user_id', $userId)->whereNull('dibaca_pada')->count();
    }
}
