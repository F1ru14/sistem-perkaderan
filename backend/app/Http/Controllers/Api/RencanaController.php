<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\StateConflictException;
use App\Http\Controllers\Controller;
use App\Http\Resources\RencanaResource;
use App\Http\Resources\TujuanResource;
use App\Models\Pendampingan;
use App\Models\RencanaPengembangan;
use App\Models\TujuanPengembangan;
use App\Services\RencanaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RencanaController extends Controller
{
    public function __construct(private RencanaService $rencana) {}

    public function tambahTujuan(Request $request, Pendampingan $pendampingan)
    {
        Gate::authorize('suntingRencanaDraf', $pendampingan);
        $data = $request->validate([
            'judul' => ['required', 'string', 'min:5', 'max:120'],
            'indikator_keberhasilan' => ['required', 'string', 'min:5', 'max:300'],
            'tanggal_target' => ['required', 'date_format:Y-m-d'],
        ], [
            'judul.required' => 'Judul tujuan wajib diisi (5–120 karakter).',
            'judul.min' => 'Judul tujuan wajib diisi (5–120 karakter).',
            'judul.max' => 'Judul tujuan wajib diisi (5–120 karakter).',
            'indikator_keberhasilan.required' => 'Indikator keberhasilan wajib diisi (5–300 karakter).',
            'indikator_keberhasilan.min' => 'Indikator keberhasilan wajib diisi (5–300 karakter).',
            'indikator_keberhasilan.max' => 'Indikator keberhasilan wajib diisi (5–300 karakter).',
            'tanggal_target.required' => 'Tanggal target tidak boleh sebelum hari ini.',
            'tanggal_target.date_format' => 'Tanggal target tidak boleh sebelum hari ini.',
        ]);
        $tujuan = $this->rencana->tambahTujuan($pendampingan, $request->user(), $data);

        return response()->json(['data' => (new TujuanResource($tujuan))->resolve()], 201);
    }

    public function ubahTujuan(Request $request, TujuanPengembangan $tujuan)
    {
        $tujuan->load('rencana.pendampingan');
        $p = $tujuan->rencana->pendampingan;
        $rencana = $tujuan->rencana;

        if ($rencana->status === 'draf') {
            Gate::authorize('suntingRencanaDraf', $p);
            $data = $request->validate([
                'judul' => ['sometimes', 'string', 'min:5', 'max:120'],
                'indikator_keberhasilan' => ['sometimes', 'string', 'min:5', 'max:300'],
                'tanggal_target' => ['sometimes', 'date_format:Y-m-d'],
            ], [
                'judul.min' => 'Judul tujuan wajib diisi (5–120 karakter).',
                'judul.max' => 'Judul tujuan wajib diisi (5–120 karakter).',
                'indikator_keberhasilan.min' => 'Indikator keberhasilan wajib diisi (5–300 karakter).',
                'indikator_keberhasilan.max' => 'Indikator keberhasilan wajib diisi (5–300 karakter).',
                'tanggal_target.date_format' => 'Tanggal target tidak boleh sebelum hari ini.',
            ]);
            $hasil = $this->rencana->ubahTujuan($tujuan, $request->user(), $data);

            return response()->json(['data' => (new TujuanResource($hasil->load('riwayat')))->resolve()]);
        }

        Gate::authorize('kelolaFasilitator', $p);
        $data = $request->validate([
            'judul' => ['sometimes', 'string'],
            'indikator_keberhasilan' => ['sometimes', 'string'],
            'tanggal_target' => ['sometimes', 'date_format:Y-m-d'],
            'alasan' => ['nullable', 'string', 'max:500'],
            'status' => ['sometimes', 'in:terbuka,tercapai,tidak_tercapai'],
        ], [
            'tanggal_target.date_format' => 'Tanggal target tidak boleh sebelum hari ini.',
            'alasan.max' => 'Alasan perubahan tanggal wajib diisi (5–500 karakter).',
            'status.in' => 'Status tujuan tidak valid.',
        ]);

        if (isset($data['judul']) && $data['judul'] !== $tujuan->judul) {
            throw new StateConflictException('Judul tujuan terkunci setelah rencana diterbitkan.');
        }
        if (isset($data['indikator_keberhasilan']) && $data['indikator_keberhasilan'] !== $tujuan->indikator_keberhasilan) {
            throw new StateConflictException('Indikator keberhasilan terkunci setelah rencana diterbitkan.');
        }

        if (isset($data['tanggal_target']) && $data['tanggal_target'] !== $tujuan->tanggal_target->toDateString()) {
            $alasan = trim((string) ($data['alasan'] ?? ''));
            if (mb_strlen($alasan) < 5 || mb_strlen($alasan) > 500) {
                throw ValidationException::withMessages([
                    'alasan' => 'Alasan perubahan tanggal wajib diisi (5–500 karakter).',
                ]);
            }
            $tujuan = $this->rencana->ubahTujuan($tujuan, $request->user(), [
                'tanggal_target' => $data['tanggal_target'],
                'alasan_perubahan' => $alasan,
            ]);
        }
        if (isset($data['status'])) {
            $tujuan = $this->rencana->ubahStatusTujuan($tujuan, $request->user(), $data['status']);
        }

        return response()->json(['data' => (new TujuanResource($tujuan->fresh('riwayat')))->resolve()]);
    }

    public function hapusTujuan(Request $request, TujuanPengembangan $tujuan)
    {
        $tujuan->load('rencana.pendampingan');
        $p = $tujuan->rencana->pendampingan;
        Gate::authorize('suntingRencanaDraf', $p);
        $this->rencana->hapusTujuan($tujuan, $request->user());

        return response()->noContent();
    }

    public function terbitkan(Request $request, RencanaPengembangan $rencana)
    {
        $rencana->load('pendampingan');
        Gate::authorize('terbitkanRencana', $rencana->pendampingan);
        $hasil = $this->rencana->terbitkan($rencana, $request->user());
        $hasil->load('tujuan.riwayat');

        return response()->json(['data' => (new RencanaResource($hasil))->resolve()]);
    }
}
