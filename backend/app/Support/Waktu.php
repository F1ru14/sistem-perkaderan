<?php

namespace App\Support;

use Carbon\Carbon;

class Waktu
{
    public const TZ = 'Asia/Jakarta';

    public const BULAN = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    public static function now(): Carbon
    {
        return now()->setTimezone(self::TZ);
    }

    public static function today(): Carbon
    {
        return self::now()->startOfDay();
    }

    public static function wib(Carbon|string|null $value): ?Carbon
    {
        if ($value === null) {
            return null;
        }

        return Carbon::parse($value)->setTimezone(self::TZ);
    }

    public static function tanggal(Carbon|string|null $value): string
    {
        $wib = self::wib($value);
        if ($wib === null) {
            return '-';
        }

        return $wib->format('d').' '.self::BULAN[(int) $wib->format('n')].' '.$wib->format('Y');
    }

    public static function waktu(Carbon|string|null $value): string
    {
        $wib = self::wib($value);
        if ($wib === null) {
            return '-';
        }

        return self::tanggal($wib).' '.$wib->format('H:i').' WIB';
    }

    /** Selisih hari kalender WIB: $to - $from. */
    public static function hariKalender(Carbon|string $from, Carbon|string|null $to = null): int
    {
        $a = Carbon::parse(self::wib($from)->toDateString());
        $b = Carbon::parse(self::wib($to ?? now())->toDateString());

        return (int) $a->diffInDays($b, false);
    }

    /** Selisih hari kerja Senin–Jumat: tanggal setelah $from sampai $to. */
    public static function hariKerja(Carbon|string $from, Carbon|string|null $to = null): int
    {
        $a = Carbon::parse(self::wib($from)->toDateString());
        $b = Carbon::parse(self::wib($to ?? now())->toDateString());
        if ($b->lte($a)) {
            return 0;
        }

        $count = 0;
        for ($d = $a->copy()->addDay(); $d->lte($b); $d->addDay()) {
            if ($d->isWeekday()) {
                $count++;
            }
        }

        return $count;
    }

    public static function tanggalMulaiSemester(string $date): Carbon
    {
        return Carbon::parse($date, self::TZ)->startOfDay();
    }
}
