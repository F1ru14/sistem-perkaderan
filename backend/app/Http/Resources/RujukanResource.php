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
        $siklus = $this->siklusMinat;
        $kaderMinat = $siklus?->kaderMinat;
        $mentorProfil = $this->mentor?->mentorProfile;

        $catatanPertemuan = $this->catatanPertemuan->map(fn ($c) => [
            'id' => $c->id,
            'rujukan_id' => $c->rujukan_id,
            'tanggal_pertemuan' => $c->tanggal_pertemuan?->toDateString(),
            'catatan' => $c->catatan,
            'tanggal_pertemuan_berikutnya' => $c->tanggal_pertemuan_berikutnya?->toDateString(),
            'disunting_pada' => $c->disunting_pada?->toIso8601String(),
            'created_at' => $c->created_at?->toIso8601String(),
            'updated_at' => $c->updated_at?->toIso8601String(),
        ])->values()->all();

        $data = [
            'id' => $this->id,
            'siklus_minat_id' => $this->siklus_minat_id,
            'pendampingan_id' => $siklus?->pendampingan_id,
            'status' => $this->status,
            'mentor' => [
                'id' => $this->mentor?->id,
                'nama' => $this->mentor?->name,
            ],
            'kader' => $siklus?->kader ? ['id' => $siklus->kader->id, 'nama' => $siklus->kader->name] : null,
            'minat' => $siklus?->minat ? (new MinatRingkasResource($siklus->minat))->resolve() : null,
            'alasan_kebutuhan' => $this->alasan_kebutuhan,
            'catatan_hasil' => $this->catatan_hasil,
            'alasan_penolakan' => $this->alasan_penolakan,
            'alasan_pembatalan' => $this->alasan_pembatalan,
            'persetujuan_kader_at' => $this->persetujuan_kader_at?->toIso8601String(),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'jumlah_catatan_pertemuan' => count($catatanPertemuan),
            'catatan_pertemuan' => $catatanPertemuan,
            'siklus_status' => $siklus?->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];

        if ($this->viewerRole === 'kader') {
            $data['bisa_refleksi'] = $this->status === 'selesai' && $siklus?->status === 'aktif';
            $data['refleksi'] = $this->refleksi
                ? (new RefleksiRujukanResource($this->refleksi))->resolve()
                : null;

            return $data;
        }

        $data['mentor']['jabatan_organisasi'] = $mentorProfil?->jabatan_organisasi;
        $data['motivasi'] = $kaderMinat?->motivasi;
        $data['tujuan_awal'] = $kaderMinat?->tujuan_awal ?? [];
        $data['catatan_untuk_mentor'] = $this->catatan_untuk_mentor;
        $data['riwayat'] = $this->riwayat->map(fn ($r) => [
            'id' => $r->id,
            'jenis' => $r->jenis,
            'status_asal' => $r->status_asal,
            'status_tujuan' => $r->status_tujuan,
            'aktor_id' => $r->aktor_id,
            'catatan' => $r->catatan,
            'created_at' => $r->created_at?->toIso8601String(),
        ])->values()->all();

        if (in_array($this->viewerRole, ['fasilitator', 'admin'], true)) {
            $data['contact_email'] = $mentorProfil?->contact_email;
            $data['contact_whatsapp'] = $mentorProfil?->contact_whatsapp;
            $data['mentor']['contact_email'] = $mentorProfil?->contact_email;
            $data['mentor']['contact_whatsapp'] = $mentorProfil?->contact_whatsapp;
            $data['refleksi'] = $this->refleksi
                ? (new RefleksiRujukanResource($this->refleksi))->resolve()
                : null;
        }

        return $data;
    }
}
