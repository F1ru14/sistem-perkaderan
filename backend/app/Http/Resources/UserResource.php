<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'role' => $this->role,
            'status' => $this->status,
            'must_change_password' => (bool) $this->must_change_password,
            'onboarding_selesai' => $this->onboardingSelesai(),
            'tes_minat_selesai' => $this->role === 'kader' ? $this->tesMinatHasil()->exists() : false,
            'profil' => $this->profil(),
        ];
    }

    private function profil(): ?array
    {
        if ($this->role === 'kader' && $this->kaderProfile) {
            return [
                'nim' => $this->kaderProfile->nim,
                'whatsapp' => $this->kaderProfile->whatsapp,
                'angkatan' => $this->kaderProfile->angkatan,
                'siap_rujukan' => (bool) $this->kaderProfile->siap_rujukan,
            ];
        }
        if ($this->role === 'fasilitator' && $this->facilitatorProfile) {
            return [
                'kapasitas' => $this->facilitatorProfile->kapasitas,
                'beban_aktif' => $this->pendampinganSebagaiFasilitator()->where('status', 'aktif')->count(),
                'rumpun' => $this->facilitatorProfile->rumpun ?? [],
            ];
        }
        if ($this->role === 'mentor' && $this->mentorProfile) {
            return [
                'jabatan_organisasi' => $this->mentorProfile->jabatan_organisasi,
                'biografi' => $this->mentorProfile->biografi,
                'contact_email' => $this->mentorProfile->contact_email,
                'contact_whatsapp' => $this->mentorProfile->contact_whatsapp,
                'minat_keahlian' => $this->minatMentor->map(fn ($m) => (new MinatRingkasResource($m))->resolve())->values()->all(),
            ];
        }

        return null;
    }
}
