<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\StateConflictException;
use App\Http\Controllers\Controller;
use App\Http\Resources\AdminUserResource;
use App\Models\Minat;
use App\Models\Pendampingan;
use App\Models\RujukanMentor;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PemeliharaanService;
use App\Services\PencocokanService;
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
        private PencocokanService $pencocokan,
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
            'rumpun' => ['nullable', 'array', 'min:1'],
            'rumpun.*' => ['required', 'string', 'distinct', Rule::in(array_keys(Minat::RUMPUN))],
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
            'rumpun.array' => 'Pilih sedikitnya satu rumpun cakupan.',
            'rumpun.min' => 'Pilih sedikitnya satu rumpun cakupan.',
            'rumpun.*.required' => 'Pilih sedikitnya satu rumpun cakupan.',
            'rumpun.*.distinct' => 'Rumpun cakupan tidak boleh duplikat.',
            'rumpun.*.in' => 'Rumpun cakupan tidak valid.',
        ]);

        $rumpun = array_values($data['rumpun'] ?? array_keys(Minat::RUMPUN));
        $sandi = Validasi::sandiSementara(12);
        $user = $this->pencocokan->transaksiDenganKunci(function () use ($data, $sandi, $request, $rumpun) {
            if ($data['role'] === 'fasilitator') {
                $belum = $this->pencocokan->rumpunBelumTercakup(null, $rumpun);
                if ($belum !== []) {
                    $nama = implode(', ', array_map(fn (string $r) => Minat::RUMPUN[$r] ?? $r, $belum));
                    throw ValidationException::withMessages([
                        'rumpun' => "Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif. Belum tercakup: {$nama}.",
                    ]);
                }
            }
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
                $user->facilitatorProfile()->create(['kapasitas' => 10, 'rumpun' => $rumpun]);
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
        if ($request->exists('name')) {
            $request->merge([
                'name' => trim((string) $request->input('name')),
            ]);
        }
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'min:3', 'max:100'],
            'role' => ['sometimes', Rule::in(['kader', 'fasilitator', 'mentor', 'admin'])],
        ], [
            'name.min' => 'Nama lengkap wajib diisi (3–100 karakter).',
            'name.max' => 'Nama lengkap wajib diisi (3–100 karakter).',
            'role.in' => 'Peran tidak valid.',
        ]);

        $target = $this->pencocokan->transaksiDenganKunci(function () use ($user, $data, $request) {
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $target->load(['kaderProfile', 'facilitatorProfile', 'mentorProfile', 'minatMentor']);
            $roleBaru = $data['role'] ?? $target->role;

            if ($roleBaru !== $target->role) {
                if ($roleBaru === 'kader') {
                    throw ValidationException::withMessages(['role' => 'Peran Kader hanya diperoleh melalui pendaftaran mandiri.']);
                }
                if ($target->role === 'admin' && $target->isActive() && User::where('role', 'admin')->where('status', 'aktif')->count() <= 1) {
                    throw new StateConflictException('Admin aktif terakhir tidak dapat dinonaktifkan atau diubah perannya.');
                }
                $penghalang = $this->dataPenghalang($target);
                if ($penghalang !== []) {
                    throw new StateConflictException(implode(' ', $penghalang));
                }
            }

            $sebelum = ['nama' => $target->name, 'peran' => $target->role];
            $target->update(['name' => $data['name'] ?? $target->name, 'role' => $roleBaru]);
            if ($roleBaru === 'fasilitator') {
                $target->facilitatorProfile()->firstOrCreate(
                    ['user_id' => $target->id],
                    ['kapasitas' => 10, 'rumpun' => array_keys(Minat::RUMPUN)],
                );
            }
            if ($roleBaru === 'mentor') {
                $target->mentorProfile()->firstOrCreate(['user_id' => $target->id], []);
            }
            $this->audit->catat($request->user(), 'ubah_pengguna', 'pengguna', $target->id, $sebelum, [
                'nama' => $target->name,
                'peran' => $target->role,
            ]);

            return $target;
        });

        return response()->json(['data' => (new AdminUserResource($this->muat($target->fresh())))->resolve()]);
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

        $target = $this->pencocokan->transaksiDenganKunci(function () use ($data, $request, $user) {
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $target->load(['kaderProfile', 'facilitatorProfile', 'mentorProfile', 'minatMentor']);
            if ($data['status'] === $target->status) {
                return $target;
            }
            if ($data['status'] === 'nonaktif') {
                if ($target->role === 'admin' && $target->isActive() && User::where('role', 'admin')->where('status', 'aktif')->count() <= 1) {
                    throw new StateConflictException('Admin aktif terakhir tidak dapat dinonaktifkan atau diubah perannya.');
                }
                $penghalang = $this->dataPenghalang($target);
                if ($penghalang !== []) {
                    throw new StateConflictException(implode(' ', $penghalang));
                }
                $target->update(['status' => 'nonaktif']);
                DB::table('sessions')->where('user_id', $target->id)->delete();
            } else {
                $target->update(['status' => 'aktif']);
            }
            $this->audit->catat($request->user(), $data['status'] === 'nonaktif' ? 'nonaktifkan_akun' : 'aktifkan_akun', 'pengguna', $target->id, null, ['status' => $target->status]);

            return $target;
        });

        return response()->json(['data' => (new AdminUserResource($this->muat($target)))->resolve()]);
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

        $target = $this->pencocokan->transaksiDenganKunci(function () use ($data, $request, $user) {
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $target->load(['kaderProfile', 'facilitatorProfile', 'mentorProfile', 'minatMentor']);

            $acuan = Waktu::wib($target->last_login_at ?? $target->created_at);
            $dorman = $target->status === 'aktif' && $acuan->copy()->addMonths(6)->lte(Waktu::today());
            if (! $dorman && ! ($target->status === 'nonaktif' && $data['keputusan'] === 'aktifkan_kembali')) {
                throw new StateConflictException('Akun bukan akun dorman atau status tidak sesuai.');
            }

            if ($data['keputusan'] === 'nonaktifkan') {
                if ($target->role === 'admin' && $target->isActive() && User::where('role', 'admin')->where('status', 'aktif')->count() <= 1) {
                    throw new StateConflictException('Admin aktif terakhir tidak dapat dinonaktifkan atau diubah perannya.');
                }
                $penghalang = $this->dataPenghalang($target);
                if ($penghalang !== []) {
                    throw new StateConflictException(implode(' ', $penghalang));
                }
                $target->update(['status' => 'nonaktif']);
                DB::table('sessions')->where('user_id', $target->id)->delete();
            } else {
                $target->update(['status' => 'aktif']);
            }
            $this->audit->catat($request->user(), 'keputusan_dorman', 'pengguna', $target->id, null, [
                'status' => $target->status,
                'keputusan' => $data['keputusan'],
                'alasan' => $data['catatan'] ?? null,
            ]);

            return $target;
        });

        return response()->json(['data' => (new AdminUserResource($this->muat($target)))->resolve()]);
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
            if ($user->isActive()) {
                $rumpunTerdampak = array_values(array_intersect(
                    $user->facilitatorProfile?->rumpun ?? [],
                    $this->pencocokan->rumpunBelumTercakup($user->id),
                ));
                foreach ($rumpunTerdampak as $rumpun) {
                    $label = Minat::RUMPUN[$rumpun] ?? $rumpun;
                    $halangan[] = "Fasilitator ini satu-satunya Fasilitator aktif untuk rumpun {$label}. Tambahkan Fasilitator pengganti atau ubah cakupannya.";
                }
            }
        }
        if ($user->role === 'mentor') {
            $rujukan = RujukanMentor::where('mentor_id', $user->id)->whereIn('status', ['menunggu', 'diterima'])->count();
            if ($rujukan > 0) {
                $halangan[] = "Mentor masih memiliki {$rujukan} rujukan menunggu/diterima.";
            }
            if ($user->isActive()) {
                $rumpunSendiri = $this->pencocokan->rumpunMentor($user);
                foreach ($rumpunSendiri as $rumpun) {
                    if (! $this->pencocokan->adaMentorAktifUntukRumpun($rumpun, $user->id)) {
                        $label = Minat::RUMPUN[$rumpun] ?? $rumpun;
                        $halangan[] = "Mentor ini satu-satunya Mentor aktif untuk rumpun {$label}. Tambahkan Mentor pengganti atau ubah minat keahliannya.";
                    }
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
