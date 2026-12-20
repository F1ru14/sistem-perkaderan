<?php

namespace App\Support;

class Validasi
{
    public static function normalisasiSurel(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public static function normalisasiUsername(string $username): string
    {
        return mb_strtolower(trim($username));
    }

    public static function usernameValid(string $username): bool
    {
        return preg_match('/^[a-z0-9._-]{3,30}$/', $username) === 1;
    }

    public static function normalisasiWa(?string $nomor): ?string
    {
        if ($nomor === null) {
            return null;
        }
        $nomor = trim($nomor);
        $plus = str_starts_with($nomor, '+');
        $digit = preg_replace('/\D+/', '', $nomor);
        if ($digit === '' || $digit === null) {
            return null;
        }
        if ($plus) {
            if (! str_starts_with($digit, '62')) {
                return null;
            }
        } elseif (str_starts_with($digit, '0')) {
            $digit = '62'.substr($digit, 1);
        } elseif (str_starts_with($digit, '8')) {
            $digit = '62'.$digit;
        } elseif (! str_starts_with($digit, '62')) {
            return null;
        }

        if (! preg_match('/^628\d{7,12}$/', $digit)) {
            return null;
        }

        return $digit;
    }

    public static function sandiKuat(string $sandi): bool
    {
        return strlen($sandi) >= 8
            && strlen($sandi) <= 72
            && preg_match('/\pL/u', $sandi) === 1
            && preg_match('/\d/', $sandi) === 1;
    }

    public static function sandiSementara(int $panjang = 12): string
    {
        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz';
        $angka = '23456789';
        $semua = $huruf.$angka;
        $sandi = $huruf[random_int(0, strlen($huruf) - 1)].$angka[random_int(0, strlen($angka) - 1)];
        while (strlen($sandi) < $panjang) {
            $sandi .= $semua[random_int(0, strlen($semua) - 1)];
        }

        return str_shuffle($sandi);
    }
}
