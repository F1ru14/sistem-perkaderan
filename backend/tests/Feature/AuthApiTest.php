<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    public function test_csrf_cookie_endpoint_tersedia(): void
    {
        $res = $this->get('/sanctum/csrf-cookie');
        $res->assertNoContent();
        $res->assertCookie('XSRF-TOKEN');
    }

    public function test_register_kader_mengembalikan_201_dan_sesi_aktif(): void
    {
        $admin = $this->buatAdmin();

        $res = $this->postJson('/api/register', [
            'name' => '  Siti Aminah  ',
            'email' => 'Siti@Example.com',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'nim' => 'A12345',
            'whatsapp' => '081234567890',
            'angkatan' => 2024,
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.user.email', 'siti@example.com')
            ->assertJsonPath('data.user.name', 'Siti Aminah')
            ->assertJsonPath('data.user.role', 'kader')
            ->assertJsonPath('data.user.status', 'aktif')
            ->assertJsonPath('data.user.profil.nim', 'A12345')
            ->assertJsonPath('data.user.profil.whatsapp', '6281234567890');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('notifikasi', ['user_id' => $admin->id, 'jenis' => 'kader_baru']);
        $this->getJson('/api/me')->assertOk()->assertJsonPath('data.role', 'kader');
    }

    public function test_register_duplikat_dan_invalid_422_format_galat(): void
    {
        $this->buatKader('Lama', 'lama@example.com', 'NIM12345');
        $res = $this->postJson('/api/register', [
            'name' => 'Baru',
            'email' => 'lama@example.com',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'nim' => 'NIM12345',
            'whatsapp' => '081234567890',
            'angkatan' => 2024,
        ]);
        $res->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_FAILED')
            ->assertJsonStructure(['message', 'code', 'errors' => ['email', 'nim']]);
        $this->assertGuest();

        $res2 = $this->postJson('/api/register', [
            'name' => 'A',
            'email' => 'bukan-surel',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
            'nim' => '12',
            'whatsapp' => '12345',
            'angkatan' => 1990,
        ]);
        $res2->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame(1, User::count());
    }

    public function test_login_gagal_401_akun_nonaktif_403_dan_rate_limit_429(): void
    {
        $kader = $this->buatKader('Kader', 'kader@example.com');

        $this->postJson('/api/login', ['email' => 'kader@example.com', 'password' => 'Salah123'])
            ->assertStatus(401)->assertJsonPath('code', 'INVALID_CREDENTIALS');
        $this->assertGuest();

        $kader->update(['status' => 'nonaktif']);
        $this->postJson('/api/login', ['email' => 'kader@example.com', 'password' => 'Kader123'])
            ->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');

        $kader->update(['status' => 'aktif']);
        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/login', ['email' => 'kader@example.com', 'password' => 'Salah123'])->assertStatus(401);
        }
        $this->postJson('/api/login', ['email' => 'kader@example.com', 'password' => 'Kader123'])
            ->assertStatus(429)->assertJsonPath('code', 'RATE_LIMITED');
    }

    public function test_login_me_logout_dan_session(): void
    {
        $kader = $this->buatKader('Kader Login', 'login@example.com');

        $res = $this->postJson('/api/login', ['email' => 'LOGIN@example.com', 'password' => 'Kader123']);
        $res->assertOk()->assertJsonPath('data.user.email', 'login@example.com');
        $this->assertAuthenticated();
        $this->assertNotNull($kader->fresh()->last_login_at);

        $this->getJson('/api/me')->assertOk()->assertJsonPath('data.id', $kader->id);
        $this->postJson('/api/logout')->assertNoContent();
        $this->getJson('/api/me')->assertStatus(401)->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_must_change_password_memblokir_rute_lain_dan_change_password_mencabut_sesi_lain(): void
    {
        $admin = $this->buatAdmin('Admin Baru', 'adminbaru@example.com');
        $admin->update(['must_change_password' => true, 'password' => Hash::make('Sementara123')]);

        $this->postJson('/api/login', ['email' => 'adminbaru@example.com', 'password' => 'Sementara123'])
            ->assertOk()->assertJsonPath('data.user.must_change_password', true);

        $this->getJson('/api/me')->assertOk();
        $this->getJson('/api/minat')->assertStatus(403)->assertJsonPath('code', 'PASSWORD_CHANGE_REQUIRED');
        $this->postJson('/api/logout')->assertNoContent();

        $this->postJson('/api/login', ['email' => 'adminbaru@example.com', 'password' => 'Sementara123']);
        $this->postJson('/api/change-password', [
            'current_password' => 'Salah123',
            'password' => 'BaruSekali123',
            'password_confirmation' => 'BaruSekali123',
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        $this->postJson('/api/change-password', [
            'current_password' => 'Sementara123',
            'password' => 'BaruSekali123',
            'password_confirmation' => 'BaruSekali123',
        ])->assertNoContent();
        $admin->refresh();
        $this->assertFalse($admin->must_change_password);
        $this->assertTrue(Hash::check('BaruSekali123', $admin->password));
        $this->getJson('/api/minat')->assertOk();
    }
}
