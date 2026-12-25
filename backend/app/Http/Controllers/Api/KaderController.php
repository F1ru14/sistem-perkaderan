<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\AsesmenResource;
use App\Http\Resources\PendampinganResource;
use App\Http\Resources\RefleksiRujukanResource;
use App\Http\Resources\RefleksiSesiResource;
use App\Http\Resources\SiklusMinatResource;
use App\Models\Asesmen;
use App\Models\CatatanSesi;
use App\Models\KaderMinat;
use App\Models\Pendampingan;
use App\Models\RujukanMentor;
use App\Models\SiklusMinat;
use App\Models\TesMinatHasil;
use App\Services\AsesmenService;
use App\Services\PencocokanService;
use App\Services\RujukanService;
use App\Services\SesiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KaderController extends Controller
{
    public function __construct(private PencocokanService $pencocokan) {}

    public function fasilitatorTersedia()
    {
        $kandidat = $this->pencocokan->kandidatMemenuhiSyarat()
            ->map(fn ($u) => [
                'id' => $u->id,
                'nama' => $u->name,
                'beban_aktif' => $this->pencocokan->bebanAktif($u->id),
                'kapasitas' => $u->facilitatorProfile?->kapasitas ?? 0,
                'rumpun' => $u->facilitatorProfile?->rumpun ?? [],
            ])->values()->all();

        return response()->json(['data' => $kandidat]);
    }

    public function permintaanPendampingan(Request $request)
    {
        $kader = $request->user();
        if (! $kader->kaderProfile) {
            throw new ApiException(403, 'ONBOARDING_REQUIRED', 'Lengkapi biodata terlebih dahulu sebelum memilih minat.');
        }

        $sudahAdaMinat = KaderMinat::where('kader_id', $kader->id)->exists();
        if (! $sudahAdaMinat && ! TesMinatHasil::where('kader_id', $kader->id)->exists()) {
            throw new ApiException(409, 'BELUM_TES_MINAT', 'Selesaikan Tes Minat terlebih dahulu.');
        }

        $minatInput = $request->input('minat');
        if (! $sudahAdaMinat && is_array($minatInput) && array_is_list($minatInput)) {
            throw ValidationException::withMessages(['minat' => 'Pilih tepat 1 minat aktif.']);
        }

        $rules = [
            'fasilitator_id' => ['nullable', 'uuid'],
        ];
        if (! $sudahAdaMinat) {
            $rules += [
                'minat' => ['required', 'array'],
                'minat.minat_id' => ['required', 'uuid', Rule::exists('minat', 'id')->where('status', 'aktif')],
                'minat.motivasi' => ['required', 'string', 'max:300'],
                'minat.tujuan_awal' => ['required', 'array', 'min:1', 'max:3'],
                'minat.tujuan_awal.*' => ['required', 'string', 'max:200'],
            ];
        }

        $input = $request->validate($rules, [
            'minat.required' => 'Pilih tepat 1 minat aktif.',
            'minat.array' => 'Pilih tepat 1 minat aktif.',
            'minat.minat_id.required' => 'Pilih tepat 1 minat aktif.',
            'minat.minat_id.uuid' => 'Pilih tepat 1 minat aktif.',
            'minat.minat_id.exists' => 'Pilih tepat 1 minat aktif.',
            'minat.motivasi.required' => 'Motivasi wajib diisi (maks. 300 karakter).',
            'minat.motivasi.max' => 'Motivasi wajib diisi (maks. 300 karakter).',
            'minat.tujuan_awal.required' => 'Isi 1–3 tujuan awal; setiap tujuan maks. 200 karakter.',
            'minat.tujuan_awal.array' => 'Isi 1–3 tujuan awal; setiap tujuan maks. 200 karakter.',
            'minat.tujuan_awal.min' => 'Isi 1–3 tujuan awal; setiap tujuan maks. 200 karakter.',
            'minat.tujuan_awal.max' => 'Isi 1–3 tujuan awal; setiap tujuan maks. 200 karakter.',
            'minat.tujuan_awal.*.required' => 'Isi 1–3 tujuan awal; setiap tujuan maks. 200 karakter.',
            'minat.tujuan_awal.*.max' => 'Isi 1–3 tujuan awal; setiap tujuan maks. 200 karakter.',
            'fasilitator_id.uuid' => 'Fasilitator yang dipilih sudah tidak tersedia. Pilih Fasilitator lain atau gunakan rekomendasi sistem.',
        ]);

        $payload = ['fasilitator_id' => $input['fasilitator_id'] ?? null];
        if (! $sudahAdaMinat) {
            $item = $input['minat'];
            $motivasi = trim((string) $item['motivasi']);
            $tujuan = array_values(array_map(fn ($t) => trim((string) $t), $item['tujuan_awal']));
            if ($motivasi === '' || in_array('', $tujuan, true)) {
                throw ValidationException::withMessages(['minat' => 'Lengkapi motivasi dan 1–3 tujuan awal untuk minat yang dipilih.']);
            }
            $payload['minat'] = [
                'minat_id' => $item['minat_id'],
                'motivasi' => $motivasi,
                'tujuan_awal' => $tujuan,
            ];
        }

        $pendampingan = $this->pencocokan->ajukanPermintaan($kader, $payload);
        $pendampingan->load(['kader.kaderProfile', 'kader.tesMinatHasil', 'fasilitator', 'kaderMinat.minat', 'siklusMinat.minat.kompetensi', 'siklusMinat.asesmen.skor', 'siklusMinat.rujukan.mentor', 'siklusMinat.rujukan.catatanPertemuan', 'siklusMinat.rujukan.riwayat', 'siklusMinat.rujukan.refleksi', 'penugasan']);

        return response()->json([
            'data' => (new PendampinganResource($pendampingan, 'kader'))->resolve(),
        ], 201);
    }

    public function batalkan(Request $request, Pendampingan $pendampingan)
    {
        Gate::authorize('batalkanSebagaiKader', $pendampingan);
        $p = $this->pencocokan->batalkanKader($pendampingan, $request->user());
        $p->load(['kader.kaderProfile', 'kader.tesMinatHasil', 'fasilitator', 'kaderMinat.minat', 'siklusMinat.minat', 'penugasan']);

        return response()->json(['data' => (new PendampinganResource($p, 'kader'))->resolve()]);
    }

    public function refleksiSesi(Request $request, CatatanSesi $sesi)
    {
        $data = $request->validate([
            'isi' => ['required', 'string', 'max:500'],
        ], [
            'isi.required' => 'Refleksi wajib diisi.',
            'isi.max' => 'Refleksi maksimal 500 karakter.',
        ]);
        $refleksi = app(SesiService::class)->refleksi($sesi, $request->user(), $data['isi']);

        return response()->json(['data' => (new RefleksiSesiResource($refleksi))->resolve()]);
    }

    public function refleksiRujukan(Request $request, RujukanMentor $rujukan)
    {
        Gate::authorize('refleksiKader', $rujukan);
        $data = $request->validate([
            'isi' => ['required', 'string', 'max:500'],
            'rencana_aksi' => ['required', 'array', 'min:1', 'max:3'],
            'rencana_aksi.*.tindakan' => ['required', 'string', 'max:200'],
            'rencana_aksi.*.tenggat' => ['required', 'date_format:Y-m-d'],
        ], [
            'isi.required' => 'Refleksi wajib diisi (5–500 karakter).',
            'isi.max' => 'Refleksi wajib diisi (5–500 karakter).',
            'rencana_aksi.required' => 'Isi 1–3 langkah rencana aksi; tenggat tidak boleh sebelum hari ini.',
            'rencana_aksi.min' => 'Isi 1–3 langkah rencana aksi; tenggat tidak boleh sebelum hari ini.',
            'rencana_aksi.max' => 'Isi 1–3 langkah rencana aksi; tenggat tidak boleh sebelum hari ini.',
            'rencana_aksi.*.tindakan.required' => 'Isi 1–3 langkah rencana aksi; tenggat tidak boleh sebelum hari ini.',
            'rencana_aksi.*.tindakan.max' => 'Isi 1–3 langkah rencana aksi; tenggat tidak boleh sebelum hari ini.',
            'rencana_aksi.*.tenggat.required' => 'Isi 1–3 langkah rencana aksi; tenggat tidak boleh sebelum hari ini.',
            'rencana_aksi.*.tenggat.date_format' => 'Isi 1–3 langkah rencana aksi; tenggat tidak boleh sebelum hari ini.',
        ]);
        $refleksi = app(RujukanService::class)->refleksiKader($rujukan, $request->user(), $data['isi'], $data['rencana_aksi']);

        return response()->json(['data' => (new RefleksiRujukanResource($refleksi))->resolve()]);
    }

    public function storeAsesmen(Request $request, SiklusMinat $siklus, string $jenis)
    {
        if (! in_array($jenis, ['awal', 'akhir'], true)) {
            abort(404);
        }
        $data = $this->validasiAsesmen($request);
        $asesmen = app(AsesmenService::class)->kirim(
            $siklus,
            $request->user(),
            $jenis,
            $this->petakanSkor($data['skor']),
            $data['komentar'] ?? null,
        );
        $asesmen->load('skor.kompetensi');

        return response()->json(['data' => (new AsesmenResource($asesmen))->resolve()], 201);
    }

    public function updateAsesmen(Request $request, Asesmen $asesmen)
    {
        $asesmen->load(['siklusMinat.pendampingan', 'skor']);
        if ($asesmen->siklusMinat->kader_id !== $request->user()->id) {
            abort(403, 'Anda tidak berwenang mengakses halaman ini.');
        }
        $data = $request->validate([
            'skor' => ['sometimes', 'array'],
            'skor.*.kompetensi_id' => ['required', 'uuid'],
            'skor.*.skor' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:500'],
        ], [
            'skor.*.skor.required' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'skor.*.skor.integer' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'skor.*.skor.between' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'komentar.max' => 'Komentar asesmen maksimal 500 karakter.',
        ]);
        $skor = isset($data['skor'])
            ? $this->petakanSkor($data['skor'])
            : $asesmen->skor->pluck('skor', 'kompetensi_id')->map(fn ($v) => (int) $v)->all();
        $komentar = $request->exists('komentar') ? ($data['komentar'] ?? null) : $asesmen->komentar;
        $hasil = app(AsesmenService::class)->sunting($asesmen, $request->user(), $skor, $komentar);
        $hasil->load('skor.kompetensi');

        return response()->json(['data' => (new AsesmenResource($hasil))->resolve()]);
    }

    public function mulaiSiklusBaru(Request $request, KaderMinat $kaderMinat)
    {
        $siklus = app(AsesmenService::class)->mulaiSiklusBaru($kaderMinat, $request->user());
        $siklus->load(['minat.kompetensi', 'asesmen.skor', 'rujukan.mentor', 'rujukan.catatanPertemuan', 'rujukan.riwayat', 'rujukan.refleksi']);

        return response()->json(['data' => (new SiklusMinatResource($siklus, 'kader'))->resolve()], 201);
    }

    /** @return array{skor: array<int, array{kompetensi_id: string, skor: int}>, komentar?: ?string} */
    private function validasiAsesmen(Request $request): array
    {
        return $request->validate([
            'skor' => ['required', 'array', 'min:1'],
            'skor.*.kompetensi_id' => ['required', 'uuid'],
            'skor.*.skor' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:500'],
        ], [
            'skor.required' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'skor.*.kompetensi_id.required' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'skor.*.skor.required' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'skor.*.skor.integer' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'skor.*.skor.between' => 'Nilai setiap kompetensi wajib diisi dengan angka 1–5.',
            'komentar.max' => 'Komentar asesmen maksimal 500 karakter.',
        ]);
    }

    /** @param array<int, array{kompetensi_id: string, skor: int|string}> $skor */
    private function petakanSkor(array $skor): array
    {
        $hasil = [];
        foreach ($skor as $item) {
            $hasil[$item['kompetensi_id']] = (int) $item['skor'];
        }

        return $hasil;
    }
}
