<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Validasi;
use Illuminate\Console\Command;

class BuatAdmin extends Command
{
    protected $signature = 'admin:buat {email} {--nama=Admin Perkaderan} {--sandi=}';

    protected $description = 'Membuat akun Admin Perkaderan awal dengan password sementara';

    public function handle(): int
    {
        $email = Validasi::normalisasiSurel((string) $this->argument('email'));
        if (User::where('email', $email)->exists()) {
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
            'email' => $email,
            'password' => $sandi,
            'role' => 'admin',
            'status' => 'aktif',
            'must_change_password' => true,
        ]);

        $this->info("Admin {$user->email} dibuat.");
        $this->line("Password sementara: {$sandi}");
        $this->warn('Tampilkan sekali; pengguna wajib mengganti password saat pertama login.');

        return self::SUCCESS;
    }
}
