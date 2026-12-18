<?php

namespace App\Services;

use App\Models\CatatanSesi;
use App\Models\Pendampingan;
use App\Models\RujukanMentor;
use App\Models\Semester;
use App\Models\TujuanPengembangan;
use App\Models\User;
use App\Support\Waktu;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class EksporService
{
    public const DATASET = ['akun', 'pendampingan', 'rencana', 'sesi', 'rujukan', 'asesmen'];

    public function __construct(private DasborService $dasbor) {}

    /** @param resource $handle */
    public function tulisCsv(string $dataset, array $f, $handle): void
    {
        if (! in_array($dataset, self::DATASET, true)) {
            throw ValidationException::withMessages(['kumpulan_data' => 'Kumpulan data tidak valid.']);
        }

        [$judul, $baris] = match ($dataset) {
            'akun' => $this->akun($f),
            'pendampingan' => $this->pendampingan($f),
            'rencana' => $this->rencana($f),
            'sesi' => $this->sesi($f),
            'rujukan' => $this->rujukan($f),
            'asesmen' => $this->asesmen($f),
        };

        if (count($baris) > 50000) {
            throw ValidationException::withMessages(['kumpulan_data' => 'Data terlalu banyak. Persempit filter ekspor.']);
        }

        fputcsv($handle, $judul);
        foreach ($baris as $row) {
            fputcsv($handle, $row);
        }
    }

    private function batas(array $f): ?array
    {
        if (empty($f['semester_id'])) {
            return null;
        }
        $s = Semester::find($f['semester_id']);
        if (! $s) {
            return null;
        }
        $mulai = Carbon::parse($s->tanggal_mulai->toDateString().' 00:00:00', Waktu::TZ)->setTimezone('UTC');
        $selesai = Carbon::parse($s->tanggal_selesai->toDateString().' 23:59:59', Waktu::TZ)->setTimezone('UTC');

        return [$mulai, $selesai, $s->tanggal_mulai->toDateString(), $s->tanggal_selesai->toDateString()];
    }

    private function filterPendampingan(Builder $q, array $f): Builder
    {
        return $this->dasbor->terapkanFilter($q, $f);
    }

    private function akun(array $f): array
    {
        $judul = ['nama', 'surel', 'peran', 'status', 'tanggal_daftar', 'terakhir_masuk', 'nim', 'angkatan'];
        $q = User::with(['kaderProfile', 'facilitatorProfile', 'mentorProfile'])->orderBy('name');
        if ($batas = $this->batas($f)) {
            $q->whereBetween('created_at', [$batas[0], $batas[1]]);
        }
        $rows = $q->get()->map(fn (User $u) => [
            $u->name,
            $u->email,
            $u->role,
            $u->status,
            Waktu::waktu($u->created_at),
            $u->last_login_at ? Waktu::waktu($u->last_login_at) : '',
            $u->kaderProfile?->nim ?? '',
            $u->kaderProfile?->angkatan ?? '',
        ])->all();

        return [$judul, $rows];
    }

    private function pendampingan(array $f): array
    {
        $judul = ['kader', 'minat', 'rumpun', 'fasilitator', 'status', 'tanggal_dibuat', 'tanggal_aktif', 'tanggal_selesai'];
        $q = Pendampingan::with(['kader', 'minat', 'fasilitator'])->orderByDesc('created_at');
        $this->filterPendampingan($q, $f);
        if ($batas = $this->batas($f)) {
            $q->whereBetween('created_at', [$batas[0], $batas[1]]);
        }
        $rows = $q->get()->map(fn (Pendampingan $p) => [
            $p->kader->name,
            $p->minat->nama,
            $p->minat->rumpunLabel(),
            $p->fasilitator?->name ?? '',
            $p->status,
            Waktu::waktu($p->created_at),
            $p->active_at ? Waktu::waktu($p->active_at) : '',
            $p->closed_at ? Waktu::waktu($p->closed_at) : '',
        ])->all();

        return [$judul, $rows];
    }

    private function rencana(array $f): array
    {
        $judul = ['kader', 'minat', 'judul_tujuan', 'indikator_keberhasilan', 'tanggal_target', 'status_tujuan', 'status_rencana'];
        $q = TujuanPengembangan::with(['rencana.pendampingan.kader', 'rencana.pendampingan.minat'])->orderBy('created_at');
        $q->whereHas('rencana.pendampingan', function ($p) use ($f) {
            $this->filterPendampingan($p, $f);
            if ($batas = $this->batas($f)) {
                $p->whereBetween('created_at', [$batas[0], $batas[1]]);
            }
        });
        $rows = $q->get()->map(function (TujuanPengembangan $t) {
            $p = $t->rencana->pendampingan;

            return [
                $p->kader->name,
                $p->minat->nama,
                $t->judul,
                $t->indikator_keberhasilan,
                $t->tanggal_target->toDateString(),
                $t->status,
                $t->rencana->status,
            ];
        })->all();

        return [$judul, $rows];
    }

    private function sesi(array $f): array
    {
        $judul = ['kader', 'minat', 'tanggal_sesi', 'moda', 'topik', 'tindak_lanjut'];
        $q = CatatanSesi::with(['pendampingan.kader', 'pendampingan.minat'])->orderByDesc('tanggal_sesi');
        $q->whereHas('pendampingan', function ($p) use ($f) {
            $this->filterPendampingan($p, $f);
            if ($batas = $this->batas($f)) {
                $p->whereBetween('tanggal_sesi', [$batas[2], $batas[3]]);
            }
        });
        $rows = $q->get()->map(fn (CatatanSesi $s) => [
            $s->pendampingan->kader->name,
            $s->pendampingan->minat->nama,
            $s->tanggal_sesi->toDateString(),
            $s->moda,
            $s->topik,
            $s->tindak_lanjut ?? '',
        ])->all();

        return [$judul, $rows];
    }

    private function rujukan(array $f): array
    {
        $judul = ['kader', 'minat', 'mentor', 'status', 'kontak_mentor', 'catatan_hasil', 'tanggal_dibuat'];
        $q = RujukanMentor::with(['pendampingan.kader', 'pendampingan.minat', 'mentor.mentorProfile'])->orderByDesc('created_at');
        if (! empty($f['rumpun']) || ! empty($f['minat_id']) || ! empty($f['fasilitator_id'])) {
            $q->whereHas('pendampingan', fn ($p) => $this->filterPendampingan($p, $f));
        }
        if (! empty($f['mentor_id'])) {
            $q->where('mentor_id', $f['mentor_id']);
        }
        if ($batas = $this->batas($f)) {
            $q->whereBetween('created_at', [$batas[0], $batas[1]]);
        }
        $rows = $q->get()->map(function (RujukanMentor $r) {
            $profil = $r->mentor->mentorProfile;
            $kontak = array_filter([$profil?->contact_email, $profil?->contact_whatsapp]);

            return [
                $r->pendampingan->kader->name,
                $r->pendampingan->minat->nama,
                $r->mentor->name,
                $r->status,
                implode(' / ', $kontak),
                $r->catatan_hasil ?? '',
                Waktu::waktu($r->created_at),
            ];
        })->all();

        return [$judul, $rows];
    }

    private function asesmen(array $f): array
    {
        $judul = ['kader', 'minat', 'kompetensi', 'skor_awal', 'skor_akhir', 'selisih'];
        $q = Pendampingan::with(['kader', 'minat.kompetensi', 'asesmen.skor'])->orderBy('created_at');
        $this->filterPendampingan($q, $f);
        if ($batas = $this->batas($f)) {
            $q->whereBetween('created_at', [$batas[0], $batas[1]]);
        }
        $rows = [];
        foreach ($q->get() as $p) {
            $asesmen = $p->asesmen->keyBy('jenis');
            if (! $asesmen->has('awal') || ! $asesmen->has('akhir')) {
                continue;
            }
            $awal = $asesmen['awal']->skor->pluck('skor', 'kompetensi_id');
            $akhir = $asesmen['akhir']->skor->pluck('skor', 'kompetensi_id');
            foreach ($p->minat->kompetensi as $k) {
                if (! $awal->has($k->id) || ! $akhir->has($k->id)) {
                    continue;
                }
                $a = (int) $awal[$k->id];
                $b = (int) $akhir[$k->id];
                $rows[] = [$p->kader->name, $p->minat->nama, $k->nama, $a, $b, $b - $a];
            }
        }

        return [$judul, $rows];
    }
}
