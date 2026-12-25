<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\KaderMinat;
use App\Models\Minat;
use App\Models\TesMinatHasil;
use App\Models\TesMinatSoal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TesMinatService
{
    private const URUTAN_RUMPUN = "FIELD(rumpun, 'entrepreneur','politisi','akademisi','pengabdi_persyarikatan')";

    public function __construct(private AnalitikService $analitik) {}

    /** @return array<int, array<string, mixed>> */
    public function daftarSoal(): array
    {
        return TesMinatSoal::where('status', 'aktif')
            ->with(['opsi' => fn ($q) => $q->orderBy('urutan')])
            ->orderBy('urutan')
            ->get()
            ->map(fn (TesMinatSoal $soal) => [
                'id' => $soal->id,
                'urutan' => (int) $soal->urutan,
                'teks' => $soal->teks,
                'opsi' => $soal->opsi->map(fn ($opsi) => [
                    'id' => $opsi->id,
                    'urutan' => (int) $opsi->urutan,
                    'teks' => $opsi->teks,
                ])->values()->all(),
            ])->values()->all();
    }

    public function pastikanBelumTerkunci(User $kader): void
    {
        if (KaderMinat::where('kader_id', $kader->id)->exists() || $kader->pendampinganSebagaiKader()->exists()) {
            throw new ApiException(409, 'TES_MINAT_TERKUNCI', 'Tes Minat tidak dapat diubah setelah onboarding dikirim.');
        }
    }

    /**
     * @param  array<int, mixed>  $jawaban
     * @return array{rekomendasi: array<int, array{minat_id: string, nama: string, rumpun: string}>}
     */
    public function kirim(User $kader, array $jawaban): array
    {
        return DB::transaction(function () use ($kader, $jawaban) {
            User::whereKey($kader->id)->lockForUpdate()->first();
            $this->pastikanBelumTerkunci($kader);

            $soal = TesMinatSoal::where('status', 'aktif')
                ->with(['opsi' => fn ($q) => $q->orderBy('urutan')])
                ->orderBy('urutan')
                ->get();
            if ($soal->isEmpty()) {
                throw ValidationException::withMessages(['jawaban' => 'Tes Minat belum tersedia. Hubungi Admin Perkaderan.']);
            }

            $minatAktif = Minat::where('status', 'aktif')
                ->orderByRaw(self::URUTAN_RUMPUN)
                ->orderBy('nama')
                ->get();
            if ($minatAktif->isEmpty()) {
                throw ValidationException::withMessages(['jawaban' => 'Belum ada minat aktif. Silakan hubungi Admin Perkaderan.']);
            }

            $petaJawaban = [];
            foreach ($jawaban as $item) {
                if (! is_array($item) || ! isset($item['soal_id'], $item['opsi_id'])
                    || ! is_string($item['soal_id']) || ! is_string($item['opsi_id'])) {
                    throw ValidationException::withMessages(['jawaban' => 'Jawaban Tes Minat tidak valid.']);
                }
                if (array_key_exists($item['soal_id'], $petaJawaban)) {
                    throw ValidationException::withMessages(['jawaban' => 'Jawaban Tes Minat tidak valid.']);
                }
                $petaJawaban[$item['soal_id']] = $item['opsi_id'];
            }

            $idSoalAktif = $soal->pluck('id')->all();
            if (array_diff(array_keys($petaJawaban), $idSoalAktif) !== []) {
                throw ValidationException::withMessages(['jawaban' => 'Jawaban Tes Minat tidak valid.']);
            }
            if (count($petaJawaban) !== $soal->count()) {
                throw ValidationException::withMessages(['jawaban' => 'Jawab semua soal Tes Minat sebelum mengirim.']);
            }

            $jawabanTersimpan = [];
            $opsiTerpilih = [];
            foreach ($soal as $s) {
                $opsi = $s->opsi->firstWhere('id', $petaJawaban[$s->id]);
                if (! $opsi) {
                    throw ValidationException::withMessages(['jawaban' => 'Jawaban Tes Minat tidak valid.']);
                }
                $jawabanTersimpan[] = ['soal_id' => $s->id, 'opsi_id' => $opsi->id];
                $opsiTerpilih[] = $opsi->id;
            }

            $skor = [];
            foreach ($minatAktif as $minat) {
                $skor[$minat->id] = 0;
            }
            $bobot = DB::table('tes_minat_opsi_bobot')
                ->whereIn('opsi_id', $opsiTerpilih)
                ->whereIn('minat_id', $minatAktif->pluck('id')->all())
                ->get(['minat_id', 'bobot']);
            foreach ($bobot as $baris) {
                $skor[$baris->minat_id] += (int) $baris->bobot;
            }

            $urutanKatalog = [];
            foreach ($minatAktif as $i => $minat) {
                $urutanKatalog[$minat->id] = $i;
            }
            $terurut = $minatAktif->all();
            usort($terurut, function (Minat $a, Minat $b) use ($skor, $urutanKatalog): int {
                if ($skor[$a->id] !== $skor[$b->id]) {
                    return $skor[$b->id] <=> $skor[$a->id];
                }

                return $urutanKatalog[$a->id] <=> $urutanKatalog[$b->id];
            });
            $rekomendasiIds = array_map(fn (Minat $m) => $m->id, array_slice($terurut, 0, 3));

            TesMinatHasil::create([
                'kader_id' => $kader->id,
                'jawaban' => $jawabanTersimpan,
                'skor' => $skor,
                'rekomendasi' => $rekomendasiIds,
            ]);
            $percobaanKe = TesMinatHasil::where('kader_id', $kader->id)->count();
            $this->analitik->catat('tes_minat_selesai', $kader, [
                'id_rekomendasi_utama' => $rekomendasiIds[0] ?? null,
                'jumlah_soal' => $soal->count(),
                'percobaan_ke' => $percobaanKe,
            ]);

            return [
                'rekomendasi' => array_map(
                    fn (Minat $m) => $this->ringkas($m),
                    array_slice($terurut, 0, 3),
                ),
            ];
        });
    }

    public function hasilUntukKader(User $kader): ?array
    {
        $hasil = $kader->relationLoaded('tesMinatHasil')
            ? $kader->tesMinatHasil->first()
            : TesMinatHasil::where('kader_id', $kader->id)->orderByDesc('created_at')->orderByDesc('id')->first();
        if (! $hasil) {
            return null;
        }

        $dipilih = KaderMinat::with('minat')->where('kader_id', $kader->id)->first();
        $percobaanKe = $kader->relationLoaded('tesMinatHasil')
            ? $kader->tesMinatHasil->count()
            : TesMinatHasil::where('kader_id', $kader->id)->count();

        return $this->formatHasil($hasil, $dipilih, $percobaanKe);
    }

    /** @return array<string, mixed> */
    public function formatHasil(TesMinatHasil $hasil, ?KaderMinat $minatDipilih = null, ?int $percobaanKe = null): array
    {
        $ids = is_array($hasil->rekomendasi) ? $hasil->rekomendasi : [];
        $minat = Minat::whereIn('id', $ids)->where('status', 'aktif')->get()->keyBy('id');
        $rekomendasi = [];
        foreach ($ids as $id) {
            if ($minat->has($id)) {
                $rekomendasi[] = $this->ringkas($minat[$id]);
            }
        }
        if ($minatDipilih === null) {
            $minatDipilih = KaderMinat::with('minat')->where('kader_id', $hasil->kader_id)->first();
        }

        $data = [
            'rekomendasi' => $rekomendasi,
            'percobaan_ke' => $percobaanKe ?? TesMinatHasil::where('kader_id', $hasil->kader_id)->count(),
            'dibuat_pada' => $hasil->created_at?->toIso8601String(),
        ];
        if ($minatDipilih?->minat) {
            $data['minat_dipilih'] = $this->ringkas($minatDipilih->minat);
        }

        return $data;
    }

    /** @return array{minat_id: string, nama: string, rumpun: string} */
    public function ringkas(Minat $minat): array
    {
        return [
            'minat_id' => $minat->id,
            'nama' => $minat->nama,
            'rumpun' => $minat->rumpun,
        ];
    }
}
