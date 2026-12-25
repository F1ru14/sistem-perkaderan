<?php

namespace Tests\Feature;

use App\Models\KaderMinat;
use App\Models\Minat;
use App\Models\PeristiwaAnalitik;
use App\Models\TesMinatOpsi;
use App\Models\TesMinatSoal;
use App\Models\User;
use Database\Seeders\KatalogSeeder;
use Database\Seeders\TesMinatSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TesMinatApiTest extends TestCase
{
    /** @param array<int, array{teks: string, bobot: array<string, int>}> $opsi */
    private function buatSoal(int $urutan, string $teks, array $opsi): TesMinatSoal
    {
        $soal = TesMinatSoal::create(['urutan' => $urutan, 'teks' => $teks, 'status' => 'aktif']);
        foreach ($opsi as $i => $item) {
            $baris = TesMinatOpsi::create(['soal_id' => $soal->id, 'urutan' => $i + 1, 'teks' => $item['teks']]);
            foreach ($item['bobot'] as $minatId => $bobot) {
                DB::table('tes_minat_opsi_bobot')->insert([
                    'opsi_id' => $baris->id,
                    'minat_id' => $minatId,
                    'bobot' => $bobot,
                ]);
            }
        }

        return $soal;
    }

    public function test_seeder_idempoten_dan_daftar_soal_tanpa_bobot_serta_akses(): void
    {
        $this->seed(KatalogSeeder::class);
        Minat::query()->update(['status' => 'aktif']);
        $this->seed(TesMinatSeeder::class);
        $this->seed(TesMinatSeeder::class);

        $this->assertDatabaseCount('tes_minat_soal', 20);
        $this->assertDatabaseCount('tes_minat_opsi', 80);
        $this->assertDatabaseCount('tes_minat_opsi_bobot', 160);
        $tercakup = DB::table('tes_minat_opsi_bobot')->distinct()->pluck('minat_id')->all();
        $this->assertEqualsCanonicalizing(Minat::pluck('id')->all(), $tercakup);

        $kader = $this->buatKader('Kader Tes');
        $res = $this->actingAs($kader)->getJson('/api/tes-minat')->assertOk()->assertJsonCount(20, 'data.soal');
        $this->assertCount(4, $res->json('data.soal.0.opsi'));
        $this->assertSame(1, $res->json('data.soal.0.urutan'));
        $this->assertStringNotContainsString('bobot', $res->getContent());
        $this->assertStringNotContainsString('skor', $res->getContent());

        $tanpaProfil = User::create([
            'name' => 'Kader Baru',
            'username' => 'kaderbaru',
            'email' => 'kaderbaru@test.id',
            'password' => 'Rahasia123',
            'role' => 'kader',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
        $this->actingAs($tanpaProfil)->getJson('/api/tes-minat')
            ->assertStatus(403)->assertJsonPath('code', 'ONBOARDING_REQUIRED');
        $this->actingAs($tanpaProfil)->postJson('/api/tes-minat', ['jawaban' => []])
            ->assertStatus(403)->assertJsonPath('code', 'ONBOARDING_REQUIRED');
        $this->actingAs($tanpaProfil)->getJson('/api/tes-minat/hasil')
            ->assertStatus(403)->assertJsonPath('code', 'ONBOARDING_REQUIRED');

        $fas = $this->buatFasilitator('Fas Tes');
        $this->actingAs($fas)->getJson('/api/tes-minat')->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');
        $this->actingAs($fas)->postJson('/api/tes-minat', [])->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');
        $this->actingAs($fas)->getJson('/api/tes-minat/hasil')->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');
    }

    public function test_kirim_tes_menghitung_skor_tie_break_dan_percobaan_terakhir(): void
    {
        $mA = $this->buatMinat('Alpha Ent', 'entrepreneur');
        $mB = $this->buatMinat('Beta Pol', 'politisi');
        $mC = $this->buatMinat('Gamma Aka', 'akademisi');
        $mD = $this->buatMinat('Delta Pengabdi', 'pengabdi_persyarikatan');
        $mOff = $this->buatMinat('Mati Ent', 'entrepreneur', ['K1', 'K2', 'K3'], 'nonaktif');

        $soal1 = $this->buatSoal(1, 'Soal pertama?', [
            ['teks' => 'Opsi setara', 'bobot' => [$mA->id => 3, $mB->id => 3, $mC->id => 3, $mD->id => 3, $mOff->id => 5]],
            ['teks' => 'Opsi lain', 'bobot' => [$mA->id => 1]],
            ['teks' => 'Opsi lain 2', 'bobot' => [$mB->id => 1]],
            ['teks' => 'Opsi lain 3', 'bobot' => [$mC->id => 1]],
        ]);
        $soal2 = $this->buatSoal(2, 'Soal kedua?', [
            ['teks' => 'Opsi setara dua', 'bobot' => [$mA->id => 1, $mB->id => 1, $mC->id => 1, $mD->id => 1]],
            ['teks' => 'Opsi lain empat', 'bobot' => [$mD->id => 2]],
            ['teks' => 'Opsi lain lima', 'bobot' => [$mD->id => 2]],
            ['teks' => 'Opsi lain enam', 'bobot' => [$mD->id => 2]],
        ]);
        $opsi1 = $soal1->opsi()->orderBy('urutan')->firstOrFail();
        $opsi2 = $soal2->opsi()->orderBy('urutan')->firstOrFail();
        $opsiSoal2Pertama = $opsi2->id;

        $kader = $this->buatKader('Kader Skor');

        $this->actingAs($kader)->postJson('/api/tes-minat', ['jawaban' => []])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($kader)->postJson('/api/tes-minat', ['jawaban' => [
            ['soal_id' => $soal1->id, 'opsi_id' => $opsiSoal2Pertama],
            ['soal_id' => $soal2->id, 'opsi_id' => $opsi2->id],
        ]])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertDatabaseCount('tes_minat_hasil', 0);

        $payload = ['jawaban' => [
            ['soal_id' => $soal1->id, 'opsi_id' => $opsi1->id],
            ['soal_id' => $soal2->id, 'opsi_id' => $opsi2->id],
        ]];
        $res = $this->actingAs($kader)->postJson('/api/tes-minat', $payload);
        $res->assertCreated()
            ->assertJsonCount(3, 'data.rekomendasi')
            ->assertJsonPath('data.rekomendasi.0.minat_id', $mA->id)
            ->assertJsonPath('data.rekomendasi.0.nama', 'Alpha Ent')
            ->assertJsonPath('data.rekomendasi.0.rumpun', 'entrepreneur')
            ->assertJsonPath('data.rekomendasi.1.minat_id', $mB->id)
            ->assertJsonPath('data.rekomendasi.2.minat_id', $mC->id);
        $this->assertStringNotContainsString('skor', $res->getContent());
        $this->assertStringNotContainsString('bobot', $res->getContent());
        $this->assertStringNotContainsString('jawaban', $res->getContent());

        $hasil = $kader->tesMinatHasil()->firstOrFail();
        $this->assertCount(2, $hasil->jawaban);
        $this->assertSame(4, $hasil->skor[$mA->id]);
        $this->assertSame(4, $hasil->skor[$mD->id]);
        $this->assertArrayNotHasKey($mOff->id, $hasil->skor);
        $this->assertSame([$mA->id, $mB->id, $mC->id], $hasil->rekomendasi);

        $peristiwa = PeristiwaAnalitik::where('nama', 'tes_minat_selesai')->firstOrFail();
        $this->assertEquals([
            'id_rekomendasi_utama' => $mA->id,
            'jumlah_soal' => 2,
            'percobaan_ke' => 1,
        ], $peristiwa->properti);
        $this->assertSame($kader->id, $peristiwa->aktor_id);

        $this->actingAs($kader)->getJson('/api/tes-minat/hasil')->assertOk()
            ->assertJsonCount(3, 'data.rekomendasi')
            ->assertJsonPath('data.rekomendasi.0.minat_id', $mA->id)
            ->assertJsonPath('data.percobaan_ke', 1)
            ->assertJsonStructure(['data' => ['rekomendasi', 'percobaan_ke', 'dibuat_pada']])
            ->assertJsonMissingPath('data.minat_dipilih');
        $this->actAsGetHasilTanpaRahasia($kader);

        $this->actingAs($kader)->postJson('/api/tes-minat', $payload)->assertCreated();
        $this->assertDatabaseCount('tes_minat_hasil', 2);
        $this->actingAs($kader)->getJson('/api/tes-minat/hasil')->assertOk()
            ->assertJsonPath('data.percobaan_ke', 2);
        $this->assertSame(2, PeristiwaAnalitik::where('nama', 'tes_minat_selesai')->count());
    }

    private function actAsGetHasilTanpaRahasia(User $kader): void
    {
        $res = $this->actingAs($kader)->getJson('/api/tes-minat/hasil')->assertOk();
        $this->assertStringNotContainsString('skor', $res->getContent());
        $this->assertStringNotContainsString('bobot', $res->getContent());
        $this->assertStringNotContainsString('jawaban', $res->getContent());
    }

    public function test_rekomendasi_dilengkapi_minat_aktif_saat_skor_positif_kurang_dari_tiga(): void
    {
        $mA = $this->buatMinat('Alpha Ent', 'entrepreneur');
        $mB = $this->buatMinat('Beta Pol', 'politisi');
        $mC = $this->buatMinat('Gamma Aka', 'akademisi');
        $mD = $this->buatMinat('Delta Pengabdi', 'pengabdi_persyarikatan');
        $this->buatSoal(1, 'Pilihan tunggal?', [
            ['teks' => 'Opsi C', 'bobot' => [$mC->id => 2]],
            ['teks' => 'Opsi D', 'bobot' => [$mD->id => 1]],
            ['teks' => 'Opsi A', 'bobot' => [$mA->id => 1]],
            ['teks' => 'Opsi B', 'bobot' => [$mB->id => 1]],
        ]);
        $soal = TesMinatSoal::firstOrFail();
        $opsiC = $soal->opsi()->orderBy('urutan')->firstOrFail();

        $kader = $this->buatKader('Kader Padding');
        $this->actingAs($kader)->postJson('/api/tes-minat', ['jawaban' => [
            ['soal_id' => $soal->id, 'opsi_id' => $opsiC->id],
        ]])->assertCreated()
            ->assertJsonPath('data.rekomendasi.0.minat_id', $mC->id)
            ->assertJsonPath('data.rekomendasi.1.minat_id', $mA->id)
            ->assertJsonPath('data.rekomendasi.2.minat_id', $mB->id)
            ->assertJsonPath('data.rekomendasi.2.nama', 'Beta Pol');
    }

    public function test_gerbang_onboarding_tepat_satu_minat_tes_terkunci_dan_akses_hasil(): void
    {
        $m1 = $this->buatMinat('Minat Satu', 'entrepreneur');
        $m2 = $this->buatMinat('Minat Dua', 'politisi');
        $m3 = $this->buatMinat('Minat Tiga', 'akademisi');
        $m4 = $this->buatMinat('Minat Empat', 'pengabdi_persyarikatan');
        $fas = $this->buatFasilitator('Fas Cakupan', 5);
        $admin = $this->buatAdmin();

        $kader = $this->buatKader('Kader Onboarding');
        $payloadSatu = fn (Minat $m) => ['minat' => [
            'minat_id' => $m->id,
            'motivasi' => 'Motivasi untuk '.$m->nama,
            'tujuan_awal' => ['Tujuan awal satu'],
        ]];

        $this->actingAs($kader)->postJson('/api/kader/permintaan-pendampingan', array_merge($payloadSatu($m4), ['fasilitator_id' => $fas->id]))
            ->assertStatus(409)->assertJsonPath('code', 'BELUM_TES_MINAT');

        $this->beriHasilTes($kader, [$m1->id, $m2->id, $m3->id]);
        $this->actingAs($kader)->postJson('/api/kader/permintaan-pendampingan', ['minat' => [
            ['minat_id' => $m1->id, 'motivasi' => 'Motivasi', 'tujuan_awal' => ['Tujuan']],
            ['minat_id' => $m2->id, 'motivasi' => 'Motivasi', 'tujuan_awal' => ['Tujuan']],
        ]])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($kader)->postJson('/api/kader/permintaan-pendampingan', ['minat' => []])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertDatabaseCount('kader_minat', 0);
        $this->assertDatabaseCount('pendampingan', 0);

        // Boleh memilih minat di luar rekomendasi.
        $res = $this->actingAs($kader)->postJson('/api/kader/permintaan-pendampingan', array_merge($payloadSatu($m4), ['fasilitator_id' => $fas->id]));
        $res->assertCreated()->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.kader_minat.0.minat.id', $m4->id)
            ->assertJsonPath('data.tes_minat_hasil.minat_dipilih.minat_id', $m4->id);
        $this->assertSame(1, KaderMinat::where('kader_id', $kader->id)->count());
        $pendampingan = $res->json('data');

        $this->actingAs($kader)->postJson('/api/tes-minat', [])
            ->assertStatus(409)->assertJsonPath('code', 'TES_MINAT_TERKUNCI');
        $this->actingAs($kader)->postJson('/api/tes-minat', ['jawaban' => []])
            ->assertStatus(409)->assertJsonPath('code', 'TES_MINAT_TERKUNCI');
        $this->actingAs($kader)->getJson('/api/tes-minat/hasil')->assertOk()
            ->assertJsonPath('data.minat_dipilih.minat_id', $m4->id)
            ->assertJsonCount(3, 'data.rekomendasi');
        $this->actingAs($fas)->getJson('/api/dasbor')->assertOk()
            ->assertJsonPath('data.permintaan.0.tes_minat_hasil.minat_dipilih.minat_id', $m4->id)
            ->assertJsonCount(3, 'data.permintaan.0.tes_minat_hasil.rekomendasi');
        $this->actingAs($admin)->getJson('/api/pendampingan')->assertOk()
            ->assertJsonPath('data.0.tes_minat_hasil.minat_dipilih.minat_id', $m4->id);

        // Detail pendampingan memuat hasil tes untuk Kader, Fasilitator, Admin; bukan Mentor; tanpa bobot/jawaban/skor mentah.
        foreach ([$kader, $fas, $admin] as $viewer) {
            $detail = $this->actingAs($viewer)->getJson('/api/pendampingan/'.$pendampingan['id'])->assertOk();
            $this->assertSame($m4->id, $detail->json('data.tes_minat_hasil.minat_dipilih.minat_id'));
            $this->assertCount(3, $detail->json('data.tes_minat_hasil.rekomendasi'));
            $this->assertArrayNotHasKey('skor', $detail->json('data.tes_minat_hasil'));
            $this->assertArrayNotHasKey('jawaban', $detail->json('data.tes_minat_hasil'));
            $this->assertStringNotContainsString('bobot', $detail->getContent());
        }
        $mentor = $this->buatMentor('Mentor Uji', [$m4->id]);
        $this->actingAs($mentor)->getJson('/api/tes-minat/hasil')->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');
        $this->actingAs($mentor)->getJson('/api/pendampingan/'.$pendampingan['id'])->assertStatus(403);

        $kaderLain = $this->buatKader('Kader Lain');
        $this->actingAs($kaderLain)->getJson('/api/tes-minat/hasil')
            ->assertStatus(404)->assertJsonPath('code', 'NOT_FOUND');
        $this->actingAs($kaderLain)->getJson('/api/pendampingan/'.$pendampingan['id'])->assertStatus(403);

        // Kader yang onboarding sebelum rilis tidak wajib tes retroaktif dan tes terkunci.
        $kaderLama = $this->buatKader('Kader Lama');
        $this->buatKaderMinat($kaderLama, $m1);
        $pLama = $this->buatPendampingan($kaderLama, $fas, 'menunggu');
        $this->actingAs($kaderLama)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.onboarding_selesai', true)
            ->assertJsonPath('data.tes_minat_selesai', false);
        $this->actingAs($kaderLama)->getJson('/api/dasbor')->assertOk();
        $this->actingAs($kaderLama)->postJson('/api/tes-minat', [])
            ->assertStatus(409)->assertJsonPath('code', 'TES_MINAT_TERKUNCI');
        $this->actingAs($kaderLama)->getJson('/api/tes-minat/hasil')
            ->assertStatus(404)->assertJsonPath('code', 'NOT_FOUND');
        $this->assertSame(0, $kaderLama->tesMinatHasil()->count());
        $detailLama = $this->actingAs($kaderLama)->getJson('/api/pendampingan/'.$pLama->id)->assertOk();
        $this->assertNull($detailLama->json('data.tes_minat_hasil'));
    }
}
