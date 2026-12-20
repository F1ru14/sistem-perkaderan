<?php

namespace App\Services;

use App\Models\CatatanPertemuanMentor;
use App\Models\CatatanSesi;
use App\Models\Pendampingan;
use App\Models\PenugasanKader;
use App\Models\RujukanMentor;
use App\Models\Semester;
use App\Models\SiklusMinat;
use App\Models\User;
use App\Support\Waktu;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class EksporService
{
    public const DATASET = ['akun', 'pendampingan', 'penugasan', 'sesi', 'rujukan', 'pertemuan', 'asesmen'];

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
            'penugasan' => $this->penugasan($f),
            'sesi' => $this->sesi($f),
            'rujukan' => $this->rujukan($f),
            'pertemuan' => $this->pertemuan($f),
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
        if (! empty($f['periode_mulai']) || ! empty($f['periode_selesai'])) {
            $mulaiStr = $f['periode_mulai'] ?? '2000-01-01';
            $selesaiStr = $f['periode_selesai'] ?? Waktu::today()->toDateString();
            $mulai = Carbon::parse($mulaiStr.' 00:00:00', Waktu::TZ)->setTimezone('UTC');
            $selesai = Carbon::parse($selesaiStr.' 23:59:59', Waktu::TZ)->setTimezone('UTC');

            return [$mulai, $selesai, $mulaiStr, $selesaiStr];
        }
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
        $judul = ['nama', 'username', 'email', 'peran', 'status', 'tanggal_daftar', 'terakhir_masuk', 'nim', 'angkatan'];
        $q = User::with(['kaderProfile', 'facilitatorProfile', 'mentorProfile'])->orderBy('name');
        if ($batas = $this->batas($f)) {
            $q->whereBetween('created_at', [$batas[0], $batas[1]]);
        }
        $rows = $q->get()->map(fn (User $u) => [
            $u->name,
            $u->username,
            $u->email ?? '',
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
        $judul = ['kader', 'fasilitator', 'status', 'tanggal_dibuat', 'tanggal_aktif', 'tanggal_selesai', 'jumlah_minat'];
        $q = Pendampingan::with(['kader', 'fasilitator', 'kaderMinat'])->orderByDesc('created_at');
        $this->filterPendampingan($q, $f);
        if ($batas = $this->batas($f)) {
            $q->whereBetween('created_at', [$batas[0], $batas[1]]);
        }
        $rows = $q->get()->map(fn (Pendampingan $p) => [
            $p->kader->name,
            $p->fasilitator?->name ?? '',
            $p->status,
            Waktu::waktu($p->created_at),
            $p->active_at ? Waktu::waktu($p->active_at) : '',
            $p->closed_at ? Waktu::waktu($p->closed_at) : '',
            $p->kaderMinat->count(),
        ])->all();

        return [$judul, $rows];
    }

    private function penugasan(array $f): array
    {
        $judul = ['kader', 'pendampingan', 'judul', 'status', 'tenggat', 'catatan_kader', 'tautan_bukti', 'umpan_balik'];
        $q = PenugasanKader::with(['pendampingan.kader'])->orderBy('created_at');
        $q->whereHas('pendampingan', function ($p) use ($f) {
            $this->filterPendampingan($p, $f);
            if ($batas = $this->batas($f)) {
                $p->whereBetween('created_at', [$batas[0], $batas[1]]);
            }
        });
        $rows = $q->get()->map(fn (PenugasanKader $t) => [
            $t->pendampingan->kader->name,
            $t->pendampingan_id,
            $t->judul,
            $t->status,
            $t->tenggat?->toDateString(),
            $t->catatan_kader ?? '',
            $t->tautan_bukti ?? '',
            $t->umpan_balik ?? '',
        ])->all();

        return [$judul, $rows];
    }

    private function sesi(array $f): array
    {
        $judul = ['pendampingan', 'kader', 'tanggal_sesi', 'moda', 'topik', 'tindak_lanjut'];
        $q = CatatanSesi::with(['pendampingan.kader'])->orderByDesc('tanggal_sesi');
        $q->whereHas('pendampingan', function ($p) use ($f) {
            $this->filterPendampingan($p, $f);
            if ($batas = $this->batas($f)) {
                $p->whereBetween('created_at', [$batas[0], $batas[1]]);
            }
        });
        if ($batas = $this->batas($f)) {
            $q->whereBetween('tanggal_sesi', [$batas[2], $batas[3]]);
        }
        $rows = $q->get()->map(fn (CatatanSesi $s) => [
            $s->pendampingan_id,
            $s->pendampingan->kader->name,
            $s->tanggal_sesi->toDateString(),
            $s->moda,
            $s->topik,
            $s->tindak_lanjut ?? '',
        ])->all();

        return [$judul, $rows];
    }

    private function rujukan(array $f): array
    {
        $judul = ['kader', 'minat', 'siklus', 'mentor', 'status', 'kontak_mentor', 'catatan_hasil', 'tanggal_dibuat'];
        $q = RujukanMentor::with(['siklusMinat.kader', 'siklusMinat.minat', 'siklusMinat.pendampingan', 'mentor.mentorProfile'])->orderByDesc('created_at');
        if (! empty($f['rumpun']) || ! empty($f['minat_id']) || ! empty($f['fasilitator_id'])) {
            $q->whereHas('siklusMinat.pendampingan', fn ($p) => $this->filterPendampingan($p, $f));
        }
        if (! empty($f['rumpun']) || ! empty($f['minat_id'])) {
            $q->whereHas('siklusMinat.minat', function ($m) use ($f) {
                if (! empty($f['rumpun'])) {
                    $m->where('rumpun', $f['rumpun']);
                }
                if (! empty($f['minat_id'])) {
                    $m->where('id', $f['minat_id']);
                }
            });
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
                $r->siklusMinat->kader->name,
                $r->siklusMinat->minat->nama,
                $r->siklus_minat_id,
                $r->mentor->name,
                $r->status,
                implode(' / ', $kontak),
                $r->catatan_hasil ?? '',
                Waktu::waktu($r->created_at),
            ];
        })->all();

        return [$judul, $rows];
    }

    private function pertemuan(array $f): array
    {
        $judul = ['rujukan', 'kader', 'mentor', 'tanggal_pertemuan', 'catatan', 'tanggal_pertemuan_berikutnya'];
        $q = CatatanPertemuanMentor::with(['rujukan.siklusMinat.kader', 'rujukan.siklusMinat.minat', 'rujukan.siklusMinat.pendampingan', 'rujukan.mentor'])->orderByDesc('tanggal_pertemuan');
        if (! empty($f['rumpun']) || ! empty($f['minat_id']) || ! empty($f['fasilitator_id'])) {
            $q->whereHas('rujukan.siklusMinat.pendampingan', fn ($p) => $this->filterPendampingan($p, $f));
        }
        if (! empty($f['mentor_id'])) {
            $q->whereHas('rujukan', fn ($r) => $r->where('mentor_id', $f['mentor_id']));
        }
        if ($batas = $this->batas($f)) {
            $q->whereBetween('tanggal_pertemuan', [$batas[2], $batas[3]]);
        }
        $rows = $q->get()->map(fn (CatatanPertemuanMentor $c) => [
            $c->rujukan_id,
            $c->rujukan->siklusMinat->kader->name,
            $c->rujukan->mentor->name,
            $c->tanggal_pertemuan->toDateString(),
            $c->catatan,
            $c->tanggal_pertemuan_berikutnya?->toDateString() ?? '',
        ])->all();

        return [$judul, $rows];
    }

    private function asesmen(array $f): array
    {
        $judul = ['kader', 'minat', 'siklus', 'kompetensi', 'skor_awal', 'skor_akhir', 'selisih'];
        $q = SiklusMinat::with(['kader', 'minat.kompetensi', 'asesmen.skor', 'pendampingan.kaderMinat'])->orderBy('created_at');
        if (! empty($f['rumpun']) || ! empty($f['minat_id'])) {
            $q->whereHas('minat', function ($m) use ($f) {
                if (! empty($f['rumpun'])) {
                    $m->where('rumpun', $f['rumpun']);
                }
                if (! empty($f['minat_id'])) {
                    $m->where('id', $f['minat_id']);
                }
            });
        }
        if (! empty($f['fasilitator_id']) || ! empty($f['mentor_id'])) {
            $q->whereHas('pendampingan', fn ($p) => $this->filterPendampingan($p, $f));
        }
        if ($batas = $this->batas($f)) {
            $q->whereBetween('created_at', [$batas[0], $batas[1]]);
        }
        $rows = [];
        foreach ($q->get() as $s) {
            $asesmen = $s->asesmen->keyBy('jenis');
            if (! $asesmen->has('awal') || ! $asesmen->has('akhir')) {
                continue;
            }
            $awal = $asesmen['awal']->skor->pluck('skor', 'kompetensi_id');
            $akhir = $asesmen['akhir']->skor->pluck('skor', 'kompetensi_id');
            foreach ($s->minat->kompetensi as $k) {
                if (! $awal->has($k->id) || ! $akhir->has($k->id)) {
                    continue;
                }
                $a = (int) $awal[$k->id];
                $b = (int) $akhir[$k->id];
                $rows[] = [$s->kader->name, $s->minat->nama, $s->id, $k->nama, $a, $b, $b - $a];
            }
        }

        return [$judul, $rows];
    }
}
