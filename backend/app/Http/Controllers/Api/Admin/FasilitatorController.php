<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminUserResource;
use App\Models\FacilitatorProfile;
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
        $data = $request->validate([
            'kapasitas' => ['required', 'integer', 'between:1,999'],
        ], [
            'kapasitas.required' => 'Kapasitas wajib diisi (1–999).',
            'kapasitas.integer' => 'Kapasitas wajib diisi (1–999).',
            'kapasitas.between' => 'Kapasitas wajib diisi (1–999).',
        ]);

        $user->load('facilitatorProfile');
        $aktif = Pendampingan::where('fasilitator_id', $user->id)->where('status', 'aktif')->count();
        if ((int) $data['kapasitas'] < $aktif) {
            throw ValidationException::withMessages([
                'kapasitas' => "Kapasitas tidak boleh kurang dari jumlah Kader aktif ({$aktif}).",
            ]);
        }

        DB::transaction(function () use ($user, $data, $request) {
            FacilitatorProfile::where('user_id', $user->id)->lockForUpdate()->first();
            $sebelum = ['kapasitas' => $user->facilitatorProfile?->kapasitas];
            $user->facilitatorProfile()->updateOrCreate(['user_id' => $user->id], ['kapasitas' => (int) $data['kapasitas']]);
            $this->audit->catat($request->user(), 'atur_fasilitator', 'pengguna', $user->id, $sebelum, [
                'kapasitas' => (int) $data['kapasitas'],
            ]);
        });

        $user = $user->fresh()->load(['kaderProfile', 'facilitatorProfile', 'mentorProfile', 'minatMentor']);

        return response()->json(['data' => (new AdminUserResource($user))->resolve()]);
    }
}
