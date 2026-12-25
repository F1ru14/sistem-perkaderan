<?php

namespace Tests;

use App\Models\Asesmen;
use App\Models\KaderMinat;
use App\Models\KaderProfile;
use App\Models\Kompetensi;
use App\Models\Minat;
use App\Models\Pendampingan;
use App\Models\PendampinganRiwayat;
use App\Models\Semester;
use App\Models\SiklusMinat;
use App\Models\TesMinatHasil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

abstract class TestCase extends \Illuminate\Foundation\Testing\TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Referer', 'http://localhost:5173');
    }

    protected function buatAdmin(string $nama = 'Admin', ?string $email = null): User
    {
        return User::create([
            'name' => $nama,
            'username' => 'adm'.Str::lower(Str::random(8)),
            'email' => $email ?? Str::uuid().'@admin.test',
            'password' => Hash::make('Admin1234'),
            'role' => 'admin',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
    }

    /** @param array<int, string>|null $rumpun */
    protected function buatFasilitator(string $nama = 'Fasilitator', int $kapasitas = 5, ?array $rumpun = null): User
    {
        $user = User::create([
            'name' => $nama,
            'username' => 'fas'.Str::lower(Str::random(8)),
            'email' => Str::uuid().'@fas.test',
            'password' => Hash::make('Fasilitator123'),
            'role' => 'fasilitator',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
        $user->facilitatorProfile()->create([
            'kapasitas' => $kapasitas,
            'rumpun' => $rumpun ?? array_keys(Minat::RUMPUN),
        ]);

        return $user;
    }

    /** @param array<int, string> $minatIds */
    protected function buatMentor(string $nama = 'Mentor', array $minatIds = [], string $email = 'mentor@test.id', string $wa = '6281234567890'): User
    {
        $user = User::create([
            'name' => $nama,
            'username' => 'men'.Str::lower(Str::random(8)),
            'email' => Str::uuid().'@mentor.test',
            'password' => Hash::make('Mentor123'),
            'role' => 'mentor',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
        $user->mentorProfile()->create([
            'jabatan_organisasi' => 'Pakar',
            'contact_email' => $email,
            'contact_whatsapp' => $wa,
        ]);
        if ($minatIds) {
            $user->minatMentor()->attach($minatIds);
        }

        return $user;
    }

    protected function buatKader(string $nama = 'Kader', ?string $email = null, ?string $nim = null): User
    {
        $user = User::create([
            'name' => $nama,
            'username' => 'kad'.Str::lower(Str::random(8)),
            'email' => $email ?? Str::uuid().'@kader.test',
            'password' => Hash::make('Kader123'),
            'role' => 'kader',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
        KaderProfile::create([
            'user_id' => $user->id,
            'nim' => $nim ?? Str::upper(Str::random(8)),
            'whatsapp' => '6281234567891',
            'angkatan' => 2024,
            'siap_rujukan' => false,
        ]);

        return $user;
    }

    /** @param array<int, string> $kompetensi */
    protected function buatMinat(string $nama, string $rumpun = 'entrepreneur', array $kompetensi = ['Kompetensi A', 'Kompetensi B', 'Kompetensi C'], string $status = 'aktif'): Minat
    {
        $minat = Minat::create([
            'nama' => $nama,
            'deskripsi' => 'Deskripsi minat '.$nama,
            'rumpun' => $rumpun,
            'status' => $status,
        ]);
        foreach ($kompetensi as $i => $k) {
            Kompetensi::create(['minat_id' => $minat->id, 'nama' => $k, 'urutan' => $i + 1]);
        }

        return $minat;
    }

    protected function buatKaderMinat(User $kader, Minat $minat, array $extra = []): KaderMinat
    {
        return KaderMinat::create(array_merge([
            'kader_id' => $kader->id,
            'minat_id' => $minat->id,
            'motivasi' => 'Motivasi pengembangan diri',
            'tujuan_awal' => ['Tujuan awal pertama'],
        ], $extra));
    }

    /** @param array<int, string>|null $rekomendasi */
    protected function beriHasilTes(User $kader, ?array $rekomendasi = null): TesMinatHasil
    {
        return TesMinatHasil::create([
            'kader_id' => $kader->id,
            'jawaban' => [],
            'skor' => [],
            'rekomendasi' => $rekomendasi ?? Minat::where('status', 'aktif')->orderBy('nama')->limit(3)->pluck('id')->all(),
        ]);
    }

    protected function buatPendampingan(User $kader, ?User $fasilitator, string $status = 'aktif', array $extra = []): Pendampingan
    {
        $p = Pendampingan::create(array_merge([
            'kader_id' => $kader->id,
            'fasilitator_id' => $fasilitator?->id,
            'status' => $status,
            'active_at' => in_array($status, ['aktif', 'diakhiri'], true) ? now() : null,
        ], $extra));
        PendampinganRiwayat::create([
            'pendampingan_id' => $p->id,
            'jenis' => 'status',
            'status_asal' => null,
            'status_tujuan' => $status,
            'aktor_id' => $kader->id,
        ]);

        return $p;
    }

    protected function buatSiklus(Pendampingan $p, KaderMinat $km, string $status = 'aktif', array $extra = []): SiklusMinat
    {
        return SiklusMinat::create(array_merge([
            'pendampingan_id' => $p->id,
            'kader_id' => $p->kader_id,
            'kader_minat_id' => $km->id,
            'minat_id' => $km->minat_id,
            'status' => $status,
            'active_at' => now(),
            'closed_at' => $status === 'aktif' ? null : now(),
        ], $extra));
    }

    protected function buatSemester(string $nama = 'Semester 1', bool $aktif = true, ?string $mulai = null, ?string $selesai = null): Semester
    {
        return Semester::create([
            'nama' => $nama,
            'tanggal_mulai' => $mulai ?? now()->subMonth()->toDateString(),
            'tanggal_selesai' => $selesai ?? now()->addMonths(5)->toDateString(),
            'aktif' => $aktif,
        ]);
    }

    /** @param array<string, int> $skor */
    protected function buatAsesmen(SiklusMinat $siklus, string $jenis, array $skor, ?string $komentar = null): Asesmen
    {
        $asesmen = Asesmen::create([
            'siklus_minat_id' => $siklus->id,
            'jenis' => $jenis,
            'komentar' => $komentar,
            'submitted_at' => now(),
        ]);
        foreach ($skor as $kompetensiId => $nilai) {
            $asesmen->skor()->create(['kompetensi_id' => $kompetensiId, 'skor' => $nilai]);
        }

        return $asesmen;
    }
}
