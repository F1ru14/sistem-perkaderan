<?php

namespace App\Support;

class Label
{
    public const STATUS = [
        'menunggu' => ['Menunggu respons', 'warning'],
        'belum_terhubung' => ['Belum terhubung', 'warning'],
        'ditolak' => ['Ditolak', 'danger'],
        'aktif' => ['Aktif', 'success'],
        'dibatalkan' => ['Dibatalkan', 'neutral'],
        'selesai' => ['Selesai', 'success'],
        'diakhiri' => ['Diakhiri', 'neutral'],
        'draf' => ['Draf', 'neutral'],
        'terbuka' => ['Terbuka', 'neutral'],
        'tercapai' => ['Tercapai', 'success'],
        'tidak_tercapai' => ['Belum tercapai', 'danger'],
        'diterima' => ['Diterima', 'info'],
        'nonaktif' => ['Nonaktif', 'neutral'],
        'awal' => ['Asesmen awal', 'info'],
        'akhir' => ['Asesmen akhir', 'info'],
    ];

    public const PERAN = [
        'kader' => 'Kader',
        'fasilitator' => 'Fasilitator',
        'mentor' => 'Mentor',
        'admin' => 'Admin Perkaderan',
    ];

    public static function status(string $status): string
    {
        return self::STATUS[$status][0] ?? $status;
    }

    public static function varian(string $status): string
    {
        return self::STATUS[$status][1] ?? 'neutral';
    }

    public static function peran(string $role): string
    {
        return self::PERAN[$role] ?? $role;
    }
}
