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

    public function test_register_kader_cukup_username_dan_password_lalu_lengkapi_biodata(): void
    {
        $admin = $this->buatAdmin();

        $res = $this->postJson('/api/register', [
            'username' => '  SitiAminah  ',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.user.username', 'sitiaminah')
            ->assertJsonPath('data.user.name', 'sitiaminah')
            ->assertJsonPath('data.user.email', null)
            ->assertJsonPath('data.user.role', 'kader')
            ->assertJsonPath('data.user.status', 'aktif')
            ->assertJsonPath('data.user.profil', null)
            ->assertJsonPath('data.user.onboarding_selesai', false);
        $this->assertAuthenticated();
        $this->assertDatabaseHas('notifikasi', ['user_id' => $admin->id, 'jenis' => 'kader_baru']);
        $this->getJson('/api/me')->assertOk()->assertJsonPath('data.username', 'sitiaminah')->assertJsonPath('data.onboarding_selesai', false);
        $this->getJson('/api/dasbor')->assertStatus(403)->assertJsonPath('code', 'ONBOARDING_REQUIRED');

        $this->putJson('/api/kader/biodata', [
            'name' => '  Siti Aminah  ',
            'email' => 'Siti@Example.com',
            'nim' => 'A12345',
            'whatsapp' => '081234567890',
            'angkatan' => 2024,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Siti Aminah')
            ->assertJsonPath('data.email', 'siti@example.com')
            ->assertJsonPath('data.profil.nim', 'A12345')
            ->assertJsonPath('data.profil.whatsapp', '6281234567890')
            ->assertJsonPath('data.profil.angkatan', 2024)
            ->assertJsonPath('data.onboarding_selesai', false);
        $this->getJson('/api/dasbor')->assertStatus(403)->assertJsonPath('code', 'ONBOARDING_REQUIRED');
    }

    public function test_register_duplikat_dan_invalid_422_format_galat(): void
    {
        $lama = $this->buatKader('Lama', 'lama@example.com', 'NIM12345');
        $res = $this->postJson('/api/register', [
            'username' => $lama->username,
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ]);
        $res->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_FAILED')
            ->assertJsonStructure(['message', 'code', 'errors' => ['username']]);
        $this->assertGuest();

        $res2 = $this->postJson('/api/register', [
            'username' => 'a',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
        ]);
        $res2->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame(1, User::count());
    }

    public function test_lengkapi_biodata_menolak_duplikat_dan_data_tidak_valid(): void
    {
        $this->postJson('/api/register', [
            'username' => 'kaderbaru',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ])->assertCreated();

        $this->putJson('/api/kader/biodata', [
            'name' => 'A',
            'email' => 'bukan-email',
            'nim' => '12',
            'whatsapp' => '12345',
            'angkatan' => 1990,
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        $this->assertDatabaseMissing('kader_profiles', ['nim' => '12']);
    }

    public function test_login_gagal_401_akun_nonaktif_403_dan_rate_limit_429(): void
    {
        $kader = $this->buatKader('Kader', 'kader@example.com');

        $this->postJson('/api/login', ['username' => $kader->username, 'password' => 'Salah123'])
            ->assertStatus(401)->assertJsonPath('code', 'INVALID_CREDENTIALS');
        $this->assertGuest();

        $kader->update(['status' => 'nonaktif']);
        $this->postJson('/api/login', ['username' => $kader->username, 'password' => 'Kader123'])
            ->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');

        $kader->update(['status' => 'aktif']);
        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/login', ['username' => $kader->username, 'password' => 'Salah123'])->assertStatus(401);
        }
        $this->postJson('/api/login', ['username' => $kader->username, 'password' => 'Kader123'])
            ->assertStatus(429)->assertJsonPath('code', 'RATE_LIMITED');
    }

    public function test_login_me_logout_dan_session_dengan_username(): void
    {
        $kader = $this->buatKader('Kader Login', 'login@example.com');
        $kader->update(['username' => 'loginuser']);

        $res = $this->postJson('/api/login', ['username' => 'LOGINUSER', 'password' => 'Kader123']);
        $res->assertOk()->assertJsonPath('data.user.username', 'loginuser');
        $this->assertAuthenticated();
        $this->assertNotNull($kader->fresh()->last_login_at);

        $this->getJson('/api/me')->assertOk()->assertJsonPath('data.id', $kader->id);
        $this->postJson('/api/logout')->assertNoContent();
        $this->getJson('/api/me')->assertStatus(401)->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_must_change_password_memblokir_rute_lain_dan_change_password_mencabut_sesi_lain(): void
    {
        $admin = $this->buatAdmin('Admin Baru', 'adminbaru@example.com');
        $admin->update(['username' => 'adminbaru', 'must_change_password' => true, 'password' => Hash::make('Sementara123')]);

        $this->postJson('/api/login', ['username' => 'adminbaru', 'password' => 'Sementara123'])
            ->assertOk()->assertJsonPath('data.user.must_change_password', true);

        $this->getJson('/api/me')->assertOk();
        $this->getJson('/api/minat')->assertStatus(403)->assertJsonPath('code', 'PASSWORD_CHANGE_REQUIRED');
        $this->postJson('/api/logout')->assertNoContent();

        $this->postJson('/api/login', ['username' => 'adminbaru', 'password' => 'Sementara123']);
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
