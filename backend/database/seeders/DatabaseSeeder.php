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
        $this->call(KatalogSeeder::class);

        $admin = User::firstOrCreate(
            ['email' => 'admin@imm.test'],
            ['name' => 'Admin Perkaderan', 'password' => Hash::make('Admin1234'), 'role' => 'admin', 'status' => 'aktif', 'must_change_password' => false],
        );

        $fasilitator = User::firstOrCreate(
            ['email' => 'fasilitator@imm.test'],
            ['name' => 'Fasilitator Demo', 'password' => Hash::make('Fasilitator123'), 'role' => 'fasilitator', 'status' => 'aktif', 'must_change_password' => false],
        );
        $fasilitator->facilitatorProfile()->firstOrCreate(['user_id' => $fasilitator->id], ['kapasitas' => 10]);

        $mentor = User::firstOrCreate(
            ['email' => 'mentor@imm.test'],
            ['name' => 'Mentor Demo', 'password' => Hash::make('Mentor123'), 'role' => 'mentor', 'status' => 'aktif', 'must_change_password' => false],
        );
        $mentor->mentorProfile()->firstOrCreate(['user_id' => $mentor->id], [
            'jabatan_organisasi' => 'Praktisi & Akademisi',
            'biografi' => 'Mentor demo untuk pengujian lokal.',
            'contact_email' => 'mentor@imm.test',
            'contact_whatsapp' => '6281234567890',
        ]);

        $kader = User::firstOrCreate(
            ['email' => 'kader@imm.test'],
            ['name' => 'Kader Demo', 'password' => Hash::make('Kader123'), 'role' => 'kader', 'status' => 'aktif', 'must_change_password' => false],
        );
        KaderProfile::firstOrCreate(['user_id' => $kader->id], ['nim' => '20260001', 'whatsapp' => '6281234567891', 'angkatan' => 2024]);

        $semuaMinat = Minat::orderBy('nama')->get();
        $duaMinat = $semuaMinat->take(2);
        $fasilitator->minatFasilitator()->syncWithoutDetaching($duaMinat->pluck('id')->all());
        $mentor->minatMentor()->syncWithoutDetaching($semuaMinat->pluck('id')->all());
        Minat::whereIn('id', $duaMinat->pluck('id'))->update(['status' => 'aktif']);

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
