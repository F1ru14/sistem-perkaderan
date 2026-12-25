<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PendampinganDetailResource;
use App\Http\Resources\PendampinganResource;
use App\Models\Minat;
use App\Models\Pendampingan;
use App\Models\User;
use App\Services\AsesmenService;
use App\Services\PencocokanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PendampinganController extends Controller
{
    public function __construct(
        private PencocokanService $pencocokan,
        private AsesmenService $asesmen,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['menunggu', 'belum_terhubung', 'ditolak', 'aktif', 'dibatalkan', 'diakhiri'])],
            'rumpun' => ['nullable', Rule::in(array_keys(Minat::RUMPUN))],
            'minat_id' => ['nullable', 'uuid'],
            'fasilitator_id' => ['nullable', 'uuid'],
            'mentor_id' => ['nullable', 'uuid'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'status.in' => 'Filter tidak valid.',
            'rumpun.in' => 'Filter tidak valid.',
            'minat_id.uuid' => 'Filter tidak valid.',
            'fasilitator_id.uuid' => 'Filter tidak valid.',
            'mentor_id.uuid' => 'Filter tidak valid.',
        ]);

        $q = Pendampingan::with($this->relasiDasar())
            ->orderByDesc('created_at');

        if ($user->role === 'kader') {
            $q->where('kader_id', $user->id);
        } elseif ($user->role === 'fasilitator') {
            $q->where('fasilitator_id', $user->id);
        } elseif ($user->role !== 'admin') {
            abort(403, 'Anda tidak berwenang mengakses halaman ini.');
        }

        $this->terapkanFilter($q, $data);
        $perPage = (int) ($data['per_page'] ?? 20);
        $paginator = $q->paginate($perPage);
        $viewerRole = $user->role;

        return response()->json([
            'data' => $paginator->getCollection()->map(fn ($p) => (new PendampinganResource($p, $viewerRole))->resolve())->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, Pendampingan $pendampingan)
    {
        Gate::authorize('view', $pendampingan);

        return response()->json(['data' => $this->detailData($pendampingan, $request->user())]);
    }

    public function terima(Request $request, Pendampingan $pendampingan)
    {
        Gate::authorize('respondPermintaan', $pendampingan);
        $p = $this->pencocokan->terima($pendampingan, $request->user());

        return response()->json(['data' => $this->detailData($p, $request->user())]);
    }

    public function tolak(Request $request, Pendampingan $pendampingan)
    {
        Gate::authorize('respondPermintaan', $pendampingan);
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan penolakan wajib diisi (5–500 karakter).',
            'alasan.min' => 'Alasan penolakan wajib diisi (5–500 karakter).',
            'alasan.max' => 'Alasan penolakan wajib diisi (5–500 karakter).',
        ]);
        $p = $this->pencocokan->tolak($pendampingan, $request->user(), $data['alasan']);

        return response()->json(['data' => $this->detailData($p, $request->user())]);
    }

    /** @param array<string, mixed> $filters */
    public function terapkanFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['rumpun'])) {
            $query->whereHas('kaderMinat.minat', fn ($q) => $q->where('rumpun', $filters['rumpun']));
        }
        if (! empty($filters['minat_id'])) {
            $query->whereHas('kaderMinat', fn ($q) => $q->where('minat_id', $filters['minat_id']));
        }
        if (! empty($filters['fasilitator_id'])) {
            $query->where('fasilitator_id', $filters['fasilitator_id']);
        }
        if (! empty($filters['mentor_id'])) {
            $query->whereHas('siklusMinat.rujukan', fn ($q) => $q->where('mentor_id', $filters['mentor_id']));
        }

        return $query;
    }

    public function detailData(Pendampingan $pendampingan, User $viewer): array
    {
        $relasi = array_merge($this->relasiDasar(), [
            'riwayat',
            'penugasan.riwayat.aktor',
            'penugasan.peninjau',
            'catatanSesi.fasilitator',
            'catatanSesi.refleksi',
        ]);
        $pendampingan->load($relasi);

        $aktorIds = $pendampingan->riwayat->pluck('aktor_id')
            ->merge($pendampingan->riwayat->pluck('fasilitator_asal'))
            ->merge($pendampingan->riwayat->pluck('fasilitator_tujuan'))
            ->filter()->unique()->values();
        $aktorMap = User::whereIn('id', $aktorIds)->pluck('name', 'id')->all();

        $extra = ['aktor_map' => $aktorMap];
        $perbandinganMap = [];
        $mentorMap = [];
        foreach ($pendampingan->siklusMinat as $s) {
            if ($s->review_closed_at) {
                $perbandinganMap[$s->id] = $this->asesmen->perbandingan($s);
            }
            if (in_array($viewer->role, ['fasilitator', 'admin'], true)
                && $pendampingan->status === 'aktif'
                && $s->status === 'aktif'
                && ($viewer->role === 'admin' || $pendampingan->fasilitator_id === $viewer->id)) {
                $mentorMap[$s->id] = User::where('role', 'mentor')
                    ->where('status', 'aktif')
                    ->whereHas('minatMentor', fn ($q) => $q->where('rumpun', $s->minat->rumpun))
                    ->with(['mentorProfile', 'minatMentor'])
                    ->get()
                    ->sortBy(fn (User $m) => sprintf('%d-%s', $m->minatMentor->contains('id', $s->minat_id) ? 0 : 1, strtolower($m->name)))
                    ->values()
                    ->map(fn (User $m) => [
                        'id' => $m->id,
                        'nama' => $m->name,
                        'jabatan_organisasi' => $m->mentorProfile?->jabatan_organisasi,
                        'contact_email' => $m->mentorProfile?->contact_email,
                        'contact_whatsapp' => $m->mentorProfile?->contact_whatsapp,
                        'minat_keahlian' => $m->minatMentor->map(fn ($mm) => $mm->nama)->values()->all(),
                        'rumpun' => $this->pencocokan->rumpunMentor($m),
                        'minat_sama' => $m->minatMentor->contains('id', $s->minat_id),
                    ])->values()->all();
            }
        }
        $extra['perbandingan_map'] = $perbandinganMap;
        $extra['mentor_tersedia_map'] = $mentorMap;

        if ($viewer->role === 'admin' && in_array($pendampingan->status, ['menunggu', 'belum_terhubung', 'ditolak', 'aktif'], true)) {
            $extra['fasilitator_tersedia'] = $this->pencocokan->kandidatMemenuhiSyarat(null, false, $this->pencocokan->rumpunKader($pendampingan->kader_id))
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'nama' => $u->name,
                    'beban_aktif' => $this->pencocokan->bebanAktif($u->id),
                    'kapasitas' => $u->facilitatorProfile?->kapasitas ?? 0,
                    'rumpun' => $u->facilitatorProfile?->rumpun ?? [],
                ])->values()->all();
        }

        return (new PendampinganDetailResource($pendampingan, $viewer->role, $extra))->resolve();
    }

    /** @return array<int, string> */
    private function relasiDasar(): array
    {
        return [
            'kader.kaderProfile',
            'kader.tesMinatHasil',
            'fasilitator',
            'kaderMinat.minat',
            'siklusMinat.kader',
            'siklusMinat.kaderMinat',
            'siklusMinat.minat.kompetensi',
            'siklusMinat.asesmen.skor.kompetensi',
            'siklusMinat.rujukan.mentor.mentorProfile',
            'siklusMinat.rujukan.catatanPertemuan',
            'siklusMinat.rujukan.riwayat',
            'siklusMinat.rujukan.refleksi',
            'penugasan',
        ];
    }
}
