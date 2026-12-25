<?php

namespace Database\Seeders;

use App\Models\KaderProfile;
use App\Models\Minat;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([KatalogSeeder::class, TesMinatSeeder::class]);

        $admin = User::firstOrCreate(
            ['username' => 'admin'],
            ['name' => 'Admin Perkaderan', 'email' => 'admin@imm.test', 'password' => Hash::make('Admin1234'), 'role' => 'admin', 'status' => 'aktif', 'must_change_password' => false],
        );

        $fasilitator = User::firstOrCreate(
            ['username' => 'fasilitator'],
            ['name' => 'Fasilitator Demo', 'email' => 'fasilitator@imm.test', 'password' => Hash::make('Fasilitator123'), 'role' => 'fasilitator', 'status' => 'aktif', 'must_change_password' => false],
        );
        $fasilitator->facilitatorProfile()->firstOrCreate(
            ['user_id' => $fasilitator->id],
            ['kapasitas' => 10, 'rumpun' => array_keys(Minat::RUMPUN)],
        );

        $mentor = User::firstOrCreate(
            ['username' => 'mentor'],
            ['name' => 'Mentor Demo', 'email' => 'mentor@imm.test', 'password' => Hash::make('Mentor123'), 'role' => 'mentor', 'status' => 'aktif', 'must_change_password' => false],
        );
        $mentor->mentorProfile()->firstOrCreate(['user_id' => $mentor->id], [
            'jabatan_organisasi' => 'Praktisi & Akademisi',
            'biografi' => 'Mentor demo untuk pengujian lokal.',
            'contact_email' => 'mentor@imm.test',
            'contact_whatsapp' => '6281234567890',
        ]);

        $kader = User::firstOrCreate(
            ['username' => 'kader'],
            ['name' => 'Kader Demo', 'email' => 'kader@imm.test', 'password' => Hash::make('Kader123'), 'role' => 'kader', 'status' => 'aktif', 'must_change_password' => false],
        );
        KaderProfile::firstOrCreate(['user_id' => $kader->id], ['nim' => '20260001', 'whatsapp' => '6281234567891', 'angkatan' => 2024]);

        $semuaMinat = Minat::orderBy('nama')->get();
        $mentor->minatMentor()->syncWithoutDetaching($semuaMinat->pluck('id')->all());
        Minat::whereIn('id', $semuaMinat->pluck('id'))->update(['status' => 'aktif']);

        Semester::firstOrCreate(
            ['nama' => 'Semester Percontohan 2026/2027'],
            [
                'tanggal_mulai' => now()->startOfMonth()->toDateString(),
                'tanggal_selesai' => now()->addMonths(6)->toDateString(),
                'aktif' => true,
            ],
        );
    }
}
