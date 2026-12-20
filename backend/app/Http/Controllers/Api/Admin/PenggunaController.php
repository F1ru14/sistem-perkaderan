<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\StateConflictException;
use App\Http\Controllers\Controller;
use App\Http\Resources\AdminUserResource;
use App\Models\Pendampingan;
use App\Models\RujukanMentor;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PemeliharaanService;
use App\Support\Validasi;
use App\Support\Waktu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PenggunaController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private PemeliharaanService $pemeliharaan,
    ) {}

    public function index(Request $request)
    {
        $data = $request->validate([
            'role' => ['nullable', Rule::in(['kader', 'fasilitator', 'mentor', 'admin'])],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'dorman' => ['nullable', Rule::in(['0', '1', 0, 1])],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'role.in' => 'Filter tidak valid.',
            'status.in' => 'Filter tidak valid.',
            'dorman.in' => 'Filter tidak valid.',
        ]);

        $q = User::with(['kaderProfile', 'facilitatorProfile', 'mentorProfile', 'minatMentor'])
            ->orderByDesc('created_at');
        if (! empty($data['role'])) {
            $q->where('role', $data['role']);
        }
        if (! empty($data['status'])) {
            $q->where('status', $data['status']);
        }
        if (isset($data['dorman']) && (string) $data['dorman'] === '1') {
            $ids = $this->pemeliharaan->daftarAmbang()['akun_dorman']->pluck('id');
            $q->whereIn('id', $ids);
        }
        if (! empty($data['q'])) {
            $cari = '%'.$data['q'].'%';
            $q->where(fn ($x) => $x->where('name', 'like', $cari)->orWhere('username', 'like', $cari)->orWhere('email', 'like', $cari));
        }
        $paginator = $q->paginate((int) ($data['per_page'] ?? 20));

        return response()->json([
            'data' => $paginator->getCollection()->map(fn ($u) => (new AdminUserResource($u))->resolve())->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'username' => Validasi::normalisasiUsername((string) $request->input('username')),
            'email' => Validasi::normalisasiSurel((string) $request->input('email')),
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'username' => ['required', 'string', 'regex:/^[a-z0-9._-]{3,30}$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'role' => ['required', Rule::in(['fasilitator', 'mentor', 'admin'])],
        ], [
            'name.required' => 'Nama lengkap wajib diisi (3–100 karakter).',
            'name.min' => 'Nama lengkap wajib diisi (3–100 karakter).',
            'name.max' => 'Nama lengkap wajib diisi (3–100 karakter).',
            'username.required' => 'Username wajib diisi (3–30 karakter: huruf, angka, titik, garis bawah, atau tanda hubung).',
            'username.regex' => 'Username harus 3–30 karakter dan hanya memuat huruf, angka, titik, garis bawah, atau tanda hubung.',
            'username.unique' => 'Username sudah digunakan.',
            'email.required' => 'Format email tidak valid.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'role.required' => 'Peran tidak valid.',
            'role.in' => 'Peran tidak valid.',
        ]);

        $sandi = Validasi::sandiSementara(12);
        $user = DB::transaction(function () use ($data, $sandi, $request) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $sandi,
                'role' => $data['role'],
                'status' => 'aktif',
                'must_change_password' => true,
            ]);
            if ($data['role'] === 'fasilitator') {
                $user->facilitatorProfile()->create(['kapasitas' => 10]);
            }
            if ($data['role'] === 'mentor') {
                $user->mentorProfile()->create([]);
            }
            $this->audit->catat($request->user(), 'buat_akun', 'pengguna', $user->id, null, [
                'nama' => $user->name,
                'surel' => $user->email,
                'peran' => $user->role,
                'status' => $user->status,
            ]);

            return $user;
        });

        return response()->json([
            'data' => [
                'user' => (new AdminUserResource($this->muat($user)))->resolve(),
                'password_sementara' => $sandi,
            ],
        ], 201);
    }

    public function update(Request $request, User $user)
    {
        $request->merge([
            'name' => $request->exists('name') ? trim((string) $request->input('name')) : $user->name,
        ]);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'min:3', 'max:100'],
            'role' => ['sometimes', Rule::in(['kader', 'fasilitator', 'mentor', 'admin'])],
        ], [
            'name.min' => 'Nama lengkap wajib diisi (3–100 karakter).',
            'name.max' => 'Nama lengkap wajib diisi (3–100 karakter).',
            'role.in' => 'Peran tidak valid.',
        ]);

        $roleBaru = $data['role'] ?? $user->role;
        if ($roleBaru !== $user->role) {
            if ($roleBaru === 'kader') {
                throw ValidationException::withMessages(['role' => 'Peran Kader hanya diperoleh melalui pendaftaran mandiri.']);
            }
            if ($user->role === 'admin' && $user->isActive() && User::where('role', 'admin')->where('status', 'aktif')->count() <= 1) {
                throw new StateConflictException('Admin aktif terakhir tidak dapat dinonaktifkan atau diubah perannya.');
            }
            $penghalang = $this->dataPenghalang($user);
            if ($penghalang !== []) {
                throw new StateConflictException(implode(' ', $penghalang));
            }
        }

        DB::transaction(function () use ($user, $data, $roleBaru, $request) {
            $sebelum = ['nama' => $user->name, 'peran' => $user->role];
            $user->update(['name' => $data['name'] ?? $user->name, 'role' => $roleBaru]);
            if ($roleBaru === 'fasilitator') {
                $user->facilitatorProfile()->firstOrCreate(['user_id' => $user->id], ['kapasitas' => 10]);
            }
            if ($roleBaru === 'mentor') {
                $user->mentorProfile()->firstOrCreate(['user_id' => $user->id], []);
            }
            $this->audit->catat($request->user(), 'ubah_pengguna', 'pengguna', $user->id, $sebelum, [
                'nama' => $user->name,
                'peran' => $user->role,
            ]);
        });

        return response()->json(['data' => (new AdminUserResource($this->muat($user->fresh())))->resolve()]);
    }

    public function resetSandi(Request $request, User $user)
    {
        $sandi = Validasi::sandiSementara(12);
        $user->forceFill(['password' => $sandi, 'must_change_password' => true])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $this->audit->catat($request->user(), 'reset_sandi', 'pengguna', $user->id, null, ['wajib_ganti_sandi' => true]);

        return response()->json([
            'data' => [
                'user' => (new AdminUserResource($this->muat($user)))->resolve(),
                'password_sementara' => $sandi,
            ],
        ]);
    }

    public function status(Request $request, User $user)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['aktif', 'nonaktif'])]], [
            'status.required' => 'Status tidak valid.',
            'status.in' => 'Status tidak valid.',
        ]);
        if ($data['status'] === $user->status) {
            return response()->json(['data' => (new AdminUserResource($this->muat($user)))->resolve()]);
        }
        if ($data['status'] === 'nonaktif') {
            if ($user->role === 'admin' && $user->isActive() && User::where('role', 'admin')->where('status', 'aktif')->count() <= 1) {
                throw new StateConflictException('Admin aktif terakhir tidak dapat dinonaktifkan atau diubah perannya.');
            }
            $penghalang = $this->dataPenghalang($user);
            if ($penghalang !== []) {
                throw new StateConflictException(implode(' ', $penghalang));
            }
            $user->update(['status' => 'nonaktif']);
            DB::table('sessions')->where('user_id', $user->id)->delete();
        } else {
            $user->update(['status' => 'aktif']);
        }
        $this->audit->catat($request->user(), $data['status'] === 'nonaktif' ? 'nonaktifkan_akun' : 'aktifkan_akun', 'pengguna', $user->id, null, ['status' => $user->status]);

        return response()->json(['data' => (new AdminUserResource($this->muat($user)))->resolve()]);
    }

    public function akunDorman(Request $request)
    {
        $data = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $semua = $this->pemeliharaan->daftarAmbang()['akun_dorman'];
        $perPage = (int) ($data['per_page'] ?? 20);
        $page = (int) ($data['page'] ?? 1);
        $total = $semua->count();
        $items = $semua->forPage($page, $perPage)->values();
        $items->each(fn ($u) => $u->load(['kaderProfile', 'facilitatorProfile', 'mentorProfile', 'minatMentor']));

        return response()->json([
            'data' => $items->map(fn ($u) => (new AdminUserResource($u))->resolve())->values()->all(),
            'meta' => [
                'current_page' => $page,
                'last_page' => max(1, (int) ceil($total / $perPage)),
                'per_page' => $perPage,
                'total' => $total,
            ],
        ]);
    }

    public function keputusanDorman(Request $request, User $user)
    {
        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['nonaktifkan', 'biarkan', 'aktifkan_kembali'])],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'keputusan.required' => 'Keputusan tidak valid.',
            'keputusan.in' => 'Keputusan tidak valid.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $acuan = Waktu::wib($user->last_login_at ?? $user->created_at);
        $dorman = $user->status === 'aktif' && $acuan->copy()->addMonths(6)->lte(Waktu::today());
        if (! $dorman && ! ($user->status === 'nonaktif' && $data['keputusan'] === 'aktifkan_kembali')) {
            throw new StateConflictException('Akun bukan akun dorman atau status tidak sesuai.');
        }

        if ($data['keputusan'] === 'nonaktifkan') {
            if ($user->role === 'admin' && $user->isActive() && User::where('role', 'admin')->where('status', 'aktif')->count() <= 1) {
                throw new StateConflictException('Admin aktif terakhir tidak dapat dinonaktifkan atau diubah perannya.');
            }
            $penghalang = $this->dataPenghalang($user);
            if ($penghalang !== []) {
                throw new StateConflictException(implode(' ', $penghalang));
            }
            $user->update(['status' => 'nonaktif']);
            DB::table('sessions')->where('user_id', $user->id)->delete();
        } else {
            $user->update(['status' => 'aktif']);
        }
        $this->audit->catat($request->user(), 'keputusan_dorman', 'pengguna', $user->id, null, [
            'status' => $user->status,
            'keputusan' => $data['keputusan'],
            'alasan' => $data['catatan'] ?? null,
        ]);

        return response()->json(['data' => (new AdminUserResource($this->muat($user)))->resolve()]);
    }

    private function muat(User $user): User
    {
        return $user->fresh()->load(['kaderProfile', 'facilitatorProfile', 'mentorProfile', 'minatMentor']);
    }

    /** @return array<int, string> */
    private function dataPenghalang(User $user): array
    {
        $user->loadMissing('minatMentor');
        $halangan = [];
        if ($user->role === 'fasilitator') {
            $aktif = Pendampingan::where('fasilitator_id', $user->id)->where('status', 'aktif')->count();
            if ($aktif > 0) {
                $halangan[] = "Fasilitator masih memiliki {$aktif} pendampingan aktif.";
            }
        }
        if ($user->role === 'mentor') {
            $rujukan = RujukanMentor::where('mentor_id', $user->id)->whereIn('status', ['menunggu', 'diterima'])->count();
            if ($rujukan > 0) {
                $halangan[] = "Mentor masih memiliki {$rujukan} rujukan menunggu/diterima.";
            }
            foreach ($user->minatMentor as $minat) {
                if ($minat->status !== 'aktif') {
                    continue;
                }
                $lain = DB::table('mentor_minat')
                    ->join('users', 'users.id', '=', 'mentor_minat.mentor_id')
                    ->where('mentor_minat.minat_id', $minat->id)
                    ->where('users.status', 'aktif')
                    ->where('users.role', 'mentor')
                    ->where('users.id', '!=', $user->id)
                    ->count();
                if ($lain === 0) {
                    $halangan[] = "Mentor ini satu-satunya Mentor aktif untuk minat {$minat->nama}. Tambahkan Mentor pengganti atau nonaktifkan minatnya.";
                }
            }
        }
        if ($user->role === 'kader') {
            $terbuka = Pendampingan::where('kader_id', $user->id)->whereIn('status', Pendampingan::STATUS_OPEN)->count();
            if ($terbuka > 0) {
                $halangan[] = "Kader masih memiliki {$terbuka} permintaan atau pendampingan aktif.";
            }
        }

        return $halangan;
    }
}
