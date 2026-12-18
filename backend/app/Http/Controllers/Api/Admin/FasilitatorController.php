<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminUserResource;
use App\Models\Minat;
use App\Models\Pendampingan;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FasilitatorController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function update(Request $request, User $user)
    {
        if ($user->role !== 'fasilitator') {
            abort(404);
        }
        $request->merge([
            'cakupan_minat' => array_values(array_unique(array_filter((array) $request->input('cakupan_minat', [])))),
        ]);
        $data = $request->validate([
            'kapasitas' => ['required', 'integer', 'between:1,999'],
            'cakupan_minat' => ['required', 'array', 'min:1', 'max:2'],
            'cakupan_minat.*' => ['required', 'uuid', 'exists:minat,id'],
        ], [
            'kapasitas.required' => 'Kapasitas wajib diisi (1–999).',
            'kapasitas.integer' => 'Kapasitas wajib diisi (1–999).',
            'kapasitas.between' => 'Kapasitas wajib diisi (1–999).',
            'cakupan_minat.required' => 'Cakupan Fasilitator harus 1–2 minat aktif.',
            'cakupan_minat.min' => 'Cakupan Fasilitator harus 1–2 minat aktif.',
            'cakupan_minat.max' => 'Cakupan Fasilitator harus 1–2 minat aktif.',
            'cakupan_minat.*.exists' => 'Cakupan Fasilitator harus 1–2 minat aktif.',
        ]);

        $user->load(['facilitatorProfile', 'minatFasilitator']);
        $aktif = Pendampingan::where('fasilitator_id', $user->id)->where('status', 'aktif')->count();
        if ((int) $data['kapasitas'] < $aktif) {
            throw ValidationException::withMessages([
                'kapasitas' => "Kapasitas tidak boleh kurang dari jumlah pendampingan aktif ({$aktif}).",
            ]);
        }
        $lama = $user->minatFasilitator->pluck('id')->all();
        $baru = $data['cakupan_minat'];
        foreach (array_diff($lama, $baru) as $minatId) {
            $terkait = Pendampingan::where('fasilitator_id', $user->id)
                ->where('minat_id', $minatId)
                ->whereIn('status', ['menunggu', 'aktif'])
                ->exists();
            if ($terkait) {
                throw ValidationException::withMessages(['cakupan_minat' => 'Minat masih memiliki permintaan atau pendampingan aktif.']);
            }
        }
        foreach (array_diff($baru, $lama) as $minatId) {
            $m = Minat::find($minatId);
            if (! $m || $m->status !== 'aktif') {
                throw ValidationException::withMessages(['cakupan_minat' => 'Cakupan Fasilitator harus 1–2 minat aktif.']);
            }
        }

        DB::transaction(function () use ($user, $data, $lama, $baru, $request) {
            $sebelum = ['kapasitas' => $user->facilitatorProfile?->kapasitas, 'cakupan' => $lama];
            $user->facilitatorProfile()->updateOrCreate(['user_id' => $user->id], ['kapasitas' => (int) $data['kapasitas']]);
            $user->minatFasilitator()->sync($baru);
            $this->audit->catat($request->user(), 'atur_fasilitator', 'pengguna', $user->id, $sebelum, [
                'kapasitas' => (int) $data['kapasitas'],
                'cakupan' => $baru,
            ]);
        });

        $user = $user->fresh()->load(['kaderProfile', 'facilitatorProfile', 'mentorProfile', 'minatFasilitator', 'minatMentor']);

        return response()->json(['data' => (new AdminUserResource($user))->resolve()]);
    }
}
