<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\KaderProfile;
use App\Models\User;
use App\Services\NotifikasiService;
use App\Support\Validasi;
use App\Support\Waktu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private NotifikasiService $notifikasi) {}

    public function register(Request $request)
    {
        $request->merge([
            'username' => Validasi::normalisasiUsername((string) $request->input('username')),
        ]);

        $data = $request->validate([
            'username' => ['required', 'string', 'regex:/^[a-z0-9._-]{3,30}$/', 'unique:users,username'],
            'password' => ['required', 'string', 'confirmed', function ($attribute, $value, $fail) {
                if (! Validasi::sandiKuat((string) $value)) {
                    $fail('Password harus 8–72 karakter dan memuat huruf serta angka.');
                }
            }],
        ], [
            'username.required' => 'Username wajib diisi (3–30 karakter: huruf, angka, titik, garis bawah, atau tanda hubung).',
            'username.regex' => 'Username harus 3–30 karakter dan hanya memuat huruf, angka, titik, garis bawah, atau tanda hubung.',
            'username.unique' => 'Username sudah digunakan.',
            'password.required' => 'Password harus 8–72 karakter dan memuat huruf serta angka.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $user = User::create([
            'name' => $data['username'],
            'username' => $data['username'],
            'email' => null,
            'password' => $data['password'],
            'role' => 'kader',
            'status' => 'aktif',
            'must_change_password' => false,
            'last_login_at' => now(),
        ]);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $this->notifikasi->keAdmin(
            'kader_baru',
            'Kader baru mendaftar',
            "{$user->username} baru saja mendaftar sebagai Kader.",
            'pengguna',
            $user->id,
            "kader_baru:{$user->id}",
        );

        return response()->json([
            'data' => ['user' => (new UserResource($this->muatRelasi($user)))->resolve()],
        ], 201);
    }

    public function login(Request $request)
    {
        $request->merge(['username' => Validasi::normalisasiUsername((string) $request->input('username'))]);
        $data = $request->validate([
            'username' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $kunci = 'login:'.sha1(mb_strtolower($data['username']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw new ApiException(429, 'RATE_LIMITED', 'Terlalu banyak percobaan masuk. Coba lagi dalam beberapa menit.');
        }

        $user = User::where('username', $data['username'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($kunci, 60);
            throw new ApiException(401, 'INVALID_CREDENTIALS', 'Username atau password tidak sesuai.');
        }
        if (! $user->isActive()) {
            throw new ApiException(403, 'FORBIDDEN', 'Akun Anda nonaktif. Hubungi Admin Perkaderan.');
        }

        RateLimiter::clear($kunci);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'data' => ['user' => (new UserResource($this->muatRelasi($user)))->resolve()],
        ]);
    }

    public function lengkapiBiodata(Request $request)
    {
        $user = $request->user();
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => Validasi::normalisasiSurel((string) $request->input('email')),
            'nim' => trim((string) $request->input('nim')),
            'whatsapp' => trim((string) $request->input('whatsapp')),
        ]);
        $tahunMaks = (int) Waktu::now()->format('Y') + 1;

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')->ignore($user->id)],
            'nim' => ['required', 'regex:/^[A-Za-z0-9]{5,30}$/', Rule::unique('kader_profiles', 'nim')->ignore($user->id, 'user_id')],
            'whatsapp' => ['required', function ($attribute, $value, $fail) {
                if (Validasi::normalisasiWa((string) $value) === null) {
                    $fail('Nomor WhatsApp tidak valid. Gunakan format 08… atau 628….');
                }
            }],
            'angkatan' => ['required', 'integer', 'between:2000,'.$tahunMaks],
        ], [
            'name.required' => 'Nama lengkap wajib diisi (3–100 karakter).',
            'name.min' => 'Nama lengkap wajib diisi (3–100 karakter).',
            'name.max' => 'Nama lengkap wajib diisi (3–100 karakter).',
            'email.required' => 'Format email tidak valid.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'nim.required' => 'NIM harus 5–30 karakter alfanumerik.',
            'nim.regex' => 'NIM harus 5–30 karakter alfanumerik.',
            'nim.unique' => 'NIM sudah terdaftar.',
            'whatsapp.required' => 'Nomor WhatsApp tidak valid. Gunakan format 08… atau 628….',
            'angkatan.required' => "Angkatan harus tahun 4 digit antara 2000 dan {$tahunMaks}.",
            'angkatan.integer' => "Angkatan harus tahun 4 digit antara 2000 dan {$tahunMaks}.",
            'angkatan.between' => "Angkatan harus tahun 4 digit antara 2000 dan {$tahunMaks}.",
        ]);

        $wa = Validasi::normalisasiWa($data['whatsapp']);
        DB::transaction(function () use ($user, $data, $wa) {
            $user->update([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);
            KaderProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nim' => $data['nim'],
                    'whatsapp' => $wa,
                    'angkatan' => (int) $data['angkatan'],
                ],
            );
        });

        return response()->json([
            'data' => (new UserResource($this->muatRelasi($user->fresh())))->resolve(),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        Auth::forgetGuards();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function me(Request $request)
    {
        return response()->json(['data' => (new UserResource($this->muatRelasi($request->user())))->resolve()]);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', function ($attribute, $value, $fail) {
                if (! Validasi::sandiKuat((string) $value)) {
                    $fail('Password harus 8–72 karakter dan memuat huruf serta angka.');
                }
            }],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password harus 8–72 karakter dan memuat huruf serta angka.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Password saat ini tidak sesuai.']);
        }

        $user->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
        ])->save();
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();

        return response()->noContent();
    }

    private function muatRelasi(User $user): User
    {
        return $user->load(['kaderProfile', 'facilitatorProfile', 'mentorProfile', 'minatMentor']);
    }
}
