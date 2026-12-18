<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RujukanResource extends JsonResource
{
    public function __construct($resource, public string $viewerRole = 'kader')
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        if ($this->viewerRole === 'kader') {
            return [
                'id' => $this->id,
                'pendampingan_id' => $this->pendampingan_id,
                'status' => $this->status,
                'mentor' => ['id' => $this->mentor->id, 'nama' => $this->mentor->name],
                'catatan_hasil' => $this->catatan_hasil,
                'refleksi' => $this->refleksi ? (new RefleksiRujukanResource($this->refleksi))->resolve() : null,
                'completed_at' => $this->completed_at?->toIso8601String(),
                'created_at' => $this->created_at?->toIso8601String(),
                'updated_at' => $this->updated_at?->toIso8601String(),
            ];
        }

        $p = $this->pendampingan;
        $base = [
            'id' => $this->id,
            'pendampingan_id' => $this->pendampingan_id,
            'status' => $this->status,
            'kader' => $p && $p->kader ? ['id' => $p->kader->id, 'nama' => $p->kader->name] : null,
            'minat' => $p && $p->minat ? (new MinatRingkasResource($p->minat))->resolve() : null,
            'mentor' => ['id' => $this->mentor->id, 'nama' => $this->mentor->name],
            'tujuan_id' => $this->tujuan_id,
            'tujuan_terkait' => $this->tujuan ? [
                'id' => $this->tujuan->id,
                'judul' => $this->tujuan->judul,
                'indikator_keberhasilan' => $this->tujuan->indikator_keberhasilan,
            ] : null,
            'motivasi' => $p?->motivasi,
            'tujuan_awal' => $p ? $p->tujuanAwalList() : [],
            'alasan_kebutuhan' => $this->alasan_kebutuhan,
            'catatan_untuk_mentor' => $this->catatan_untuk_mentor,
            'catatan_pendampingan' => $this->catatan_pendampingan,
            'catatan_hasil' => $this->catatan_hasil,
            'alasan_penolakan' => $this->alasan_penolakan,
            'alasan_pembatalan' => $this->alasan_pembatalan,
            'persetujuan_kader_at' => $this->persetujuan_kader_at?->toIso8601String(),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'riwayat' => $this->riwayat->map(fn ($r) => [
                'id' => $r->id,
                'status_asal' => $r->status_asal,
                'status_tujuan' => $r->status_tujuan,
                'aktor_id' => $r->aktor_id,
                'catatan' => $r->catatan,
                'created_at' => $r->created_at?->toIso8601String(),
            ])->values()->all(),
            'refleksi' => $this->refleksi ? (new RefleksiRujukanResource($this->refleksi))->resolve() : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];

        if (in_array($this->viewerRole, ['fasilitator', 'admin'], true)) {
            $profil = $this->mentor->relationLoaded('mentorProfile') ? $this->mentor->mentorProfile : null;
            $base['mentor']['jabatan_organisasi'] = $profil?->jabatan_organisasi;
            $base['contact_email'] = $profil?->contact_email;
            $base['contact_whatsapp'] = $profil?->contact_whatsapp;
            $base['mentor']['contact_email'] = $profil?->contact_email;
            $base['mentor']['contact_whatsapp'] = $profil?->contact_whatsapp;
        }

        return $base;
    }
}
