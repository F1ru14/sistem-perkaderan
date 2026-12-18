<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RujukanResource;
use App\Models\Pendampingan;
use App\Models\RujukanMentor;
use App\Models\User;
use App\Services\RujukanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RujukanController extends Controller
{
    public function __construct(private RujukanService $rujukan) {}

    public function index(Request $request)
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['menunggu', 'diterima', 'ditolak', 'dibatalkan', 'selesai'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], ['status.in' => 'Filter tidak valid.']);

        $q = RujukanMentor::with(['pendampingan.minat', 'pendampingan.kader', 'mentor', 'tujuan', 'riwayat', 'refleksi'])
            ->where('mentor_id', $request->user()->id)
            ->orderByDesc('created_at');
        if (! empty($data['status'])) {
            $q->where('status', $data['status']);
        }
        $paginator = $q->paginate((int) ($data['per_page'] ?? 20));

        return response()->json([
            'data' => $paginator->getCollection()->map(fn ($r) => (new RujukanResource($r, 'mentor'))->resolve())->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, RujukanMentor $rujukan)
    {
        Gate::authorize('view', $rujukan);
        $viewer = $request->user();

        return response()->json(['data' => $this->resourceData($rujukan, $viewer)]);
    }

    public function store(Request $request, Pendampingan $pendampingan)
    {
        Gate::authorize('kelolaFasilitator', $pendampingan);
        $data = $request->validate([
            'mentor_id' => ['required', 'uuid'],
            'alasan_kebutuhan' => ['required', 'string', 'min:5', 'max:500'],
            'tujuan_id' => ['nullable', 'uuid'],
            'catatan_untuk_mentor' => ['nullable', 'string', 'max:500'],
            'persetujuan_kader' => ['accepted'],
        ], [
            'mentor_id.required' => 'Mentor tidak lagi memenuhi syarat.',
            'alasan_kebutuhan.required' => 'Alasan/kebutuhan wajib diisi (5–500 karakter).',
            'alasan_kebutuhan.min' => 'Alasan/kebutuhan wajib diisi (5–500 karakter).',
            'alasan_kebutuhan.max' => 'Alasan/kebutuhan wajib diisi (5–500 karakter).',
            'catatan_untuk_mentor.max' => 'Catatan untuk Mentor maksimal 500 karakter.',
            'persetujuan_kader.accepted' => 'Persetujuan kader wajib dicentang sebelum rujukan dibuat.',
        ]);
        $rujukan = $this->rujukan->buat($pendampingan, $request->user(), $data);

        return response()->json(['data' => $this->resourceData($rujukan->fresh(), $request->user())], 201);
    }

    public function batal(Request $request, RujukanMentor $rujukan)
    {
        Gate::authorize('batalkan', $rujukan);
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi (5–500 karakter).',
            'alasan.min' => 'Alasan pembatalan wajib diisi (5–500 karakter).',
            'alasan.max' => 'Alasan pembatalan wajib diisi (5–500 karakter).',
        ]);
        $hasil = $this->rujukan->batal($rujukan, $request->user(), $data['alasan']);

        return response()->json(['data' => $this->resourceData($hasil, $request->user())]);
    }

    public function terima(Request $request, RujukanMentor $rujukan)
    {
        Gate::authorize('respond', $rujukan);
        $hasil = $this->rujukan->terima($rujukan, $request->user());

        return response()->json(['data' => $this->resourceData($hasil, $request->user())]);
    }

    public function tolak(Request $request, RujukanMentor $rujukan)
    {
        Gate::authorize('respond', $rujukan);
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan penolakan wajib diisi (5–500 karakter).',
            'alasan.min' => 'Alasan penolakan wajib diisi (5–500 karakter).',
            'alasan.max' => 'Alasan penolakan wajib diisi (5–500 karakter).',
        ]);
        $hasil = $this->rujukan->tolak($rujukan, $request->user(), $data['alasan']);

        return response()->json(['data' => $this->resourceData($hasil, $request->user())]);
    }

    public function catatan(Request $request, RujukanMentor $rujukan)
    {
        Gate::authorize('kelolaMentor', $rujukan);
        $data = $request->validate([
            'catatan_pendampingan' => ['nullable', 'string', 'max:1000'],
        ], ['catatan_pendampingan.max' => 'Catatan pendampingan maksimal 1000 karakter.']);
        $hasil = $this->rujukan->catatPendampingan($rujukan, $request->user(), $data['catatan_pendampingan'] ?? null);

        return response()->json(['data' => $this->resourceData($hasil, $request->user())]);
    }

    public function selesai(Request $request, RujukanMentor $rujukan)
    {
        Gate::authorize('kelolaMentor', $rujukan);
        $data = $request->validate([
            'catatan_hasil' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'catatan_hasil.required' => 'Catatan hasil wajib diisi (5–1000 karakter).',
            'catatan_hasil.min' => 'Catatan hasil wajib diisi (5–1000 karakter).',
            'catatan_hasil.max' => 'Catatan hasil wajib diisi (5–1000 karakter).',
        ]);
        $hasil = $this->rujukan->selesai($rujukan, $request->user(), $data['catatan_hasil']);

        return response()->json(['data' => $this->resourceData($hasil, $request->user())]);
    }

    private function resourceData(RujukanMentor $rujukan, User $viewer): array
    {
        $relasi = ['pendampingan.minat', 'pendampingan.kader', 'mentor', 'tujuan', 'riwayat', 'refleksi'];
        if (in_array($viewer->role, ['fasilitator', 'admin'], true)) {
            $relasi[] = 'mentor.mentorProfile';
        }
        $rujukan->load($relasi);

        return (new RujukanResource($rujukan, $viewer->role))->resolve();
    }
}
