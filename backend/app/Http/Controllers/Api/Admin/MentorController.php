<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminUserResource;
use App\Models\Minat;
use App\Models\RujukanMentor;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PencocokanService;
use App\Support\Validasi;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MentorController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private PencocokanService $pencocokan,
    ) {}

    public function update(Request $request, User $user)
    {
        if ($user->role !== 'mentor') {
            abort(404);
        }
        $request->merge([
            'minat_keahlian' => array_values(array_unique(array_filter((array) $request->input('minat_keahlian', [])))),
            'jabatan_organisasi' => trim((string) $request->input('jabatan_organisasi')) ?: null,
            'biografi' => trim((string) $request->input('biografi')) ?: null,
            'contact_email' => trim((string) $request->input('contact_email')) ?: null,
            'contact_whatsapp' => trim((string) $request->input('contact_whatsapp')) ?: null,
        ]);

        $validator = validator($request->all(), [
            'minat_keahlian' => ['required', 'array', 'min:1'],
            'minat_keahlian.*' => ['required', 'uuid', 'exists:minat,id'],
            'jabatan_organisasi' => ['nullable', 'string', 'max:150'],
            'biografi' => ['nullable', 'string', 'max:300'],
            'contact_email' => ['nullable', 'email', 'max:254'],
            'contact_whatsapp' => ['nullable', 'string'],
        ], [
            'minat_keahlian.required' => 'Pilih sedikitnya satu minat keahlian.',
            'minat_keahlian.min' => 'Pilih sedikitnya satu minat keahlian.',
            'minat_keahlian.*.exists' => 'Pilih sedikitnya satu minat keahlian.',
            'jabatan_organisasi.max' => 'Jabatan/organisasi maksimal 150 karakter.',
            'biografi.max' => 'Biografi maksimal 300 karakter.',
            'contact_email.email' => 'Isi sedikitnya satu kontak Mentor yang valid.',
            'contact_email.max' => 'Isi sedikitnya satu kontak Mentor yang valid.',
        ]);

        $wa = null;
        $validator->after(function ($v) use ($request, &$wa) {
            $email = $request->input('contact_email');
            $nomor = $request->input('contact_whatsapp');
            if ($nomor !== null) {
                $wa = Validasi::normalisasiWa($nomor);
                if ($wa === null) {
                    $v->errors()->add('contact_whatsapp', 'Isi sedikitnya satu kontak Mentor yang valid.');
                }
            }
            if (! $email && ! $nomor) {
                $v->errors()->add('contact_email', 'Isi sedikitnya satu kontak Mentor yang valid.');
            }
        });
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
        $data = $validator->validated();

        $baru = $data['minat_keahlian'];
        $user = $this->pencocokan->transaksiDenganKunci(function () use ($user, $data, $wa, $baru, $request) {
            $segar = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($segar->role !== 'mentor') {
                abort(404);
            }
            $segar->load(['mentorProfile', 'minatMentor']);

            $daftarMinat = Minat::whereIn('id', $baru)->get()->keyBy('id');
            foreach ($baru as $minatId) {
                $m = $daftarMinat->get($minatId);
                if (! $m || $m->status !== 'aktif') {
                    throw ValidationException::withMessages(['minat_keahlian' => 'Pilih sedikitnya satu minat keahlian.']);
                }
            }

            $lama = $segar->minatMentor->pluck('id')->all();
            $rumpunLama = $segar->minatMentor->pluck('rumpun')->unique()->values()->all();
            $rumpunBaru = $daftarMinat->pluck('rumpun')->unique()->values()->all();
            if ($segar->isActive()) {
                foreach (array_diff($rumpunLama, $rumpunBaru) as $rumpun) {
                    $label = Minat::RUMPUN[$rumpun] ?? $rumpun;
                    $rujukanAktif = RujukanMentor::where('mentor_id', $segar->id)
                        ->whereIn('status', ['menunggu', 'diterima'])
                        ->whereHas('siklusMinat.minat', fn ($q) => $q->where('rumpun', $rumpun))
                        ->exists();
                    if ($rujukanAktif) {
                        throw ValidationException::withMessages([
                            'minat_keahlian' => "Mentor masih memiliki rujukan aktif untuk rumpun {$label}. Selesaikan atau batalkan rujukan sebelum melepas rumpun ini.",
                        ]);
                    }
                    if (! $this->pencocokan->adaMentorAktifUntukRumpun($rumpun, $segar->id)) {
                        throw ValidationException::withMessages([
                            'minat_keahlian' => "Mentor ini satu-satunya Mentor aktif untuk rumpun {$label}. Tambahkan Mentor pengganti atau ubah minat keahliannya.",
                        ]);
                    }
                }
            }

            $profil = $segar->mentorProfile;
            $sebelum = [
                'minat' => $lama,
                'jabatan_organisasi' => $profil?->jabatan_organisasi,
                'biografi' => $profil?->biografi,
                'punya_surel' => filled($profil?->contact_email),
                'punya_wa' => filled($profil?->contact_whatsapp),
            ];
            $segar->mentorProfile()->updateOrCreate(['user_id' => $segar->id], [
                'jabatan_organisasi' => $data['jabatan_organisasi'] ?? null,
                'biografi' => $data['biografi'] ?? null,
                'contact_email' => $data['contact_email'] ?? null,
                'contact_whatsapp' => $wa,
            ]);
            $segar->minatMentor()->sync($baru);
            $this->audit->catat($request->user(), 'atur_mentor', 'pengguna', $segar->id, $sebelum, [
                'minat' => $baru,
                'jabatan_organisasi' => $data['jabatan_organisasi'] ?? null,
                'biografi' => $data['biografi'] ?? null,
                'punya_surel' => ! empty($data['contact_email']),
                'punya_wa' => $wa !== null,
            ]);

            return $segar->fresh()->load(['kaderProfile', 'facilitatorProfile', 'mentorProfile', 'minatMentor']);
        });

        return response()->json(['data' => (new AdminUserResource($user))->resolve()]);
    }
}
