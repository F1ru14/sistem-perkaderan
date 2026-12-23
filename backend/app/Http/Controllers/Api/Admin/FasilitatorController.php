<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminUserResource;
use App\Models\Minat;
use App\Models\Pendampingan;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PencocokanService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FasilitatorController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private PencocokanService $pencocokan,
    ) {}

    public function update(Request $request, User $user)
    {
        if ($user->role !== 'fasilitator') {
            abort(404);
        }
        $data = $request->validate([
            'kapasitas' => ['required', 'integer', 'between:1,999'],
            'rumpun' => ['sometimes', 'required', 'array', 'min:1'],
            'rumpun.*' => ['required', 'string', 'distinct', Rule::in(array_keys(Minat::RUMPUN))],
        ], [
            'kapasitas.required' => 'Kapasitas wajib diisi (1–999).',
            'kapasitas.integer' => 'Kapasitas wajib diisi (1–999).',
            'kapasitas.between' => 'Kapasitas wajib diisi (1–999).',
            'rumpun.required' => 'Pilih sedikitnya satu rumpun cakupan.',
            'rumpun.array' => 'Pilih sedikitnya satu rumpun cakupan.',
            'rumpun.min' => 'Pilih sedikitnya satu rumpun cakupan.',
            'rumpun.*.required' => 'Pilih sedikitnya satu rumpun cakupan.',
            'rumpun.*.string' => 'Rumpun cakupan tidak valid.',
            'rumpun.*.distinct' => 'Rumpun cakupan tidak boleh duplikat.',
            'rumpun.*.in' => 'Rumpun cakupan tidak valid.',
        ]);

        $user = $this->pencocokan->transaksiDenganKunci(function () use ($user, $data, $request) {
            $segar = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($segar->role !== 'fasilitator') {
                abort(404);
            }
            $segar->load('facilitatorProfile');

            $aktif = Pendampingan::where('fasilitator_id', $segar->id)->where('status', 'aktif')->count();
            if ((int) $data['kapasitas'] < $aktif) {
                throw ValidationException::withMessages([
                    'kapasitas' => "Kapasitas tidak boleh kurang dari jumlah Kader aktif ({$aktif}).",
                ]);
            }

            $rumpunLama = $segar->facilitatorProfile?->rumpun ?? [];
            $rumpunBaru = array_key_exists('rumpun', $data)
                ? array_values($data['rumpun'])
                : $rumpunLama;
            foreach (array_diff($rumpunLama, $rumpunBaru) as $rumpun) {
                $label = Minat::RUMPUN[$rumpun] ?? $rumpun;
                $kaderTerdampak = Pendampingan::where('fasilitator_id', $segar->id)
                    ->where('status', 'aktif')
                    ->whereHas('kaderMinat.minat', fn ($q) => $q->where('rumpun', $rumpun))
                    ->exists();
                if ($kaderTerdampak) {
                    throw ValidationException::withMessages([
                        'rumpun' => "Fasilitator masih mendampingi Kader dengan minat rumpun {$label}. Alihkan atau akhiri pendampingan terlebih dahulu.",
                    ]);
                }
            }
            if (array_key_exists('rumpun', $data) && $segar->isActive()) {
                $belum = $this->pencocokan->rumpunBelumTercakup($segar->id, $rumpunBaru);
                if ($belum !== []) {
                    $nama = implode(', ', array_map(fn (string $r) => Minat::RUMPUN[$r] ?? $r, $belum));
                    throw ValidationException::withMessages([
                        'rumpun' => "Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif. Belum tercakup: {$nama}.",
                    ]);
                }
            }

            $sebelum = [
                'kapasitas' => $segar->facilitatorProfile?->kapasitas,
                'rumpun' => $rumpunLama,
            ];
            $segar->facilitatorProfile()->updateOrCreate(['user_id' => $segar->id], [
                'kapasitas' => (int) $data['kapasitas'],
                'rumpun' => $rumpunBaru,
            ]);
            $this->audit->catat($request->user(), 'atur_fasilitator', 'pengguna', $segar->id, $sebelum, [
                'kapasitas' => (int) $data['kapasitas'],
                'rumpun' => $rumpunBaru,
            ]);

            return $segar->fresh()->load(['kaderProfile', 'facilitatorProfile', 'mentorProfile', 'minatMentor']);
        });

        return response()->json(['data' => (new AdminUserResource($user))->resolve()]);
    }
}
