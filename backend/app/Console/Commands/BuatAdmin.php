<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Validasi;
use Illuminate\Console\Command;

class BuatAdmin extends Command
{
    protected $signature = 'admin:buat {username} {--email=} {--nama=Admin Perkaderan} {--sandi=}';

    protected $description = 'Membuat akun Admin Perkaderan awal dengan username dan password sementara';

    public function handle(): int
    {
        $username = Validasi::normalisasiUsername((string) $this->argument('username'));
        if (! Validasi::usernameValid($username)) {
            $this->error('Username harus 3–30 karakter dan hanya memuat huruf, angka, titik, garis bawah, atau tanda hubung.');

            return self::FAILURE;
        }
        if (User::where('username', $username)->exists()) {
            $this->error('Username sudah digunakan.');

            return self::FAILURE;
        }
        $email = $this->option('email') ? Validasi::normalisasiSurel((string) $this->option('email')) : null;
        if ($email && User::where('email', $email)->exists()) {
            $this->error('Email sudah terdaftar.');

            return self::FAILURE;
        }

        $sandi = (string) ($this->option('sandi') ?: Validasi::sandiSementara(12));
        if (! Validasi::sandiKuat($sandi)) {
            $this->error('Password harus 8–72 karakter dan memuat huruf serta angka.');

            return self::FAILURE;
        }

        $user = User::create([
            'name' => (string) $this->option('nama'),
            'username' => $username,
            'email' => $email,
            'password' => $sandi,
            'role' => 'admin',
            'status' => 'aktif',
            'must_change_password' => true,
        ]);

        $this->info("Admin {$user->username} dibuat.");
        $this->line("Password sementara: {$sandi}");
        $this->warn('Tampilkan sekali; pengguna wajib mengganti password saat pertama login.');

        return self::SUCCESS;
    }
}
