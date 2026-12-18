<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SemesterResource;
use App\Models\Semester;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SemesterController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index()
    {
        $daftar = Semester::orderByDesc('tanggal_mulai')->get();

        return response()->json(['data' => SemesterResource::collection($daftar)->resolve()]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $semester = Semester::create($data + ['aktif' => false]);
        $this->audit->catat($request->user(), 'buat_semester', 'semester', $semester->id, null, $data);

        return response()->json(['data' => (new SemesterResource($semester))->resolve()], 201);
    }

    public function update(Request $request, Semester $semester)
    {
        $data = $this->validasi($request, $semester);
        $sebelum = [
            'nama' => $semester->nama,
            'tanggal_mulai' => $semester->tanggal_mulai->toDateString(),
            'tanggal_selesai' => $semester->tanggal_selesai->toDateString(),
        ];
        $semester->update($data);
        $this->audit->catat($request->user(), 'sunting_semester', 'semester', $semester->id, $sebelum, $data);

        return response()->json(['data' => (new SemesterResource($semester->fresh()))->resolve()]);
    }

    public function aktifkan(Request $request, Semester $semester)
    {
        DB::transaction(function () use ($semester, $request) {
            Semester::where('id', '!=', $semester->id)->where('aktif', true)->update(['aktif' => false]);
            $semester->update(['aktif' => true]);
            $this->audit->catat($request->user(), 'aktifkan_semester', 'semester', $semester->id, null, [
                'nama' => $semester->nama,
                'aktif' => true,
            ]);
        });

        return response()->json(['data' => (new SemesterResource($semester->fresh()))->resolve()]);
    }

    private function validasi(Request $request, ?Semester $semester = null): array
    {
        $request->merge(['nama' => trim((string) $request->input('nama'))]);

        return $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:50', Rule::unique('semester', 'nama')->ignore($semester?->id)],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
        ], [
            'nama.required' => 'Nama semester wajib diisi (3–50 karakter).',
            'nama.min' => 'Nama semester wajib diisi (3–50 karakter).',
            'nama.max' => 'Nama semester wajib diisi (3–50 karakter).',
            'nama.unique' => 'Nama semester wajib diisi (3–50 karakter).',
            'tanggal_mulai.required' => 'Tanggal mulai tidak boleh setelah tanggal selesai.',
            'tanggal_mulai.date_format' => 'Tanggal mulai tidak boleh setelah tanggal selesai.',
            'tanggal_selesai.required' => 'Tanggal mulai tidak boleh setelah tanggal selesai.',
            'tanggal_selesai.date_format' => 'Tanggal mulai tidak boleh setelah tanggal selesai.',
            'tanggal_selesai.after_or_equal' => 'Tanggal mulai tidak boleh setelah tanggal selesai.',
        ]);
    }
}
