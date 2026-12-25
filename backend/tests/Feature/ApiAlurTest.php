<?php

namespace Tests\Feature;

use App\Models\Asesmen;
use App\Models\CatatanSesi;
use App\Models\KaderMinat;
use App\Models\KaderProfile;
use App\Models\Minat;
use App\Models\Notifikasi;
use App\Models\Pendampingan;
use App\Models\PenugasanKader;
use App\Models\RujukanMentor;
use App\Models\SiklusMinat;
use App\Models\User;
use Tests\TestCase;

class ApiAlurTest extends TestCase
{
    /** @return array{0: User, 1: User, 2: Minat, 3: Pendampingan, 4: SiklusMinat} */
    private function siapkanPendampingan(string $namaMinat = 'Minat Api', int $jumlahMinat = 1): array
    {
        $kader = $this->buatKader();
        $fas = $this->buatFasilitator('Fas Api', 5);
        $minatPertama = null;
        $pendampingan = null;
        $siklusPertama = null;
        for ($i = 0; $i < $jumlahMinat; $i++) {
            $minat = $this->buatMinat($namaMinat.' '.($i + 1), 'akademisi', ['Kompetensi 1', 'Kompetensi 2', 'Kompetensi 3']);
            $km = $this->buatKaderMinat($kader, $minat);
            if (! $pendampingan) {
                $pendampingan = $this->buatPendampingan($kader, $fas, 'aktif');
                $minatPertama = $minat;
            }
            $s = $this->buatSiklus($pendampingan, $km);
            if (! $siklusPertama) {
                $siklusPertama = $s;
            }
        }

        return [$kader, $fas, $minatPertama, $pendampingan, $siklusPertama];
    }

    /** @return array{minat: array{minat_id: string, motivasi: string, tujuan_awal: array<int, string>}} */
    private function payloadMinat(Minat $minat): array
    {
        return [
            'minat' => [
                'minat_id' => $minat->id,
                'motivasi' => 'Motivasi untuk '.$minat->nama,
                'tujuan_awal' => ['Tujuan awal pertama'],
            ],
        ];
    }

    public function test_onboarding_gate_dan_permintaan_pendampingan_per_kader(): void
    {
        $kader = $this->buatKader();
        $m1 = $this->buatMinat('Minat Alpha', 'entrepreneur');
        $m2 = $this->buatMinat('Minat Beta', 'politisi');
        $this->buatMinat('Minat Nonaktif', 'akademisi', ['K1', 'K2', 'K3'], 'nonaktif');
        $fas = $this->buatFasilitator('Fas', 5);

        $this->actingAs($kader)->getJson('/api/dasbor')->assertStatus(403)->assertJsonPath('code', 'ONBOARDING_REQUIRED');
        $this->actingAs($kader)->getJson('/api/me')->assertJsonPath('data.tes_minat_selesai', false);

        $this->actingAs($kader)->getJson('/api/minat')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nama', 'Minat Alpha')
            ->assertJsonPath('data.0.kompetensi.0.nama', 'Kompetensi A');

        $this->actingAs($kader)->getJson('/api/kader/fasilitator-tersedia')->assertOk()
            ->assertJsonPath('data.0.id', $fas->id)
            ->assertJsonPath('data.0.beban_aktif', 0)
            ->assertJsonPath('data.0.kapasitas', 5);

        // Onboarding tanpa hasil Tes Minat ditolak.
        $this->actingAs($kader)->postJson('/api/kader/permintaan-pendampingan', array_merge(
            $this->payloadMinat($m1),
            ['fasilitator_id' => $fas->id],
        ))->assertStatus(409)->assertJsonPath('code', 'BELUM_TES_MINAT');
        $this->assertDatabaseCount('kader_minat', 0);

        $this->beriHasilTes($kader, [$m1->id]);
        $this->actingAs($kader)->getJson('/api/me')->assertJsonPath('data.tes_minat_selesai', true);

        // Payload array (lebih dari 1 minat atau list) ditolak 422.
        $this->actingAs($kader)->postJson('/api/kader/permintaan-pendampingan', [
            'minat' => [
                ['minat_id' => $m1->id, 'motivasi' => 'Motivasi', 'tujuan_awal' => ['Tujuan']],
                ['minat_id' => $m2->id, 'motivasi' => 'Motivasi', 'tujuan_awal' => ['Tujuan']],
            ],
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertDatabaseCount('kader_minat', 0);

        $res = $this->actingAs($kader)->postJson('/api/kader/permintaan-pendampingan', array_merge(
            $this->payloadMinat($m1),
            ['fasilitator_id' => $fas->id],
        ));
        $res->assertCreated()
            ->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.kader_minat.0.minat.nama', 'Minat Alpha')
            ->assertJsonCount(1, 'data.kader_minat');
        $this->assertSame(1, Pendampingan::count());
        $this->assertDatabaseCount('kader_minat', 1);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $fas->id, 'jenis' => 'permintaan_baru']);

        $this->actingAs($kader)->getJson('/api/dasbor')->assertOk()->assertJsonPath('data.peran', 'kader');
        $this->actingAs($kader)->postJson('/api/kader/permintaan-pendampingan', $this->payloadMinat($m1))
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');

        $kader2 = $this->buatKader('Kader 2');
        $this->beriHasilTes($kader2, [$m1->id]);
        $this->actingAs($kader2)->postJson('/api/kader/permintaan-pendampingan', ['minat' => []])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($kader2)->postJson('/api/kader/permintaan-pendampingan', [])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        // Tanpa preferensi memilih Fasilitator dengan beban aktif terendah.
        $res2 = $this->actingAs($kader2)->postJson('/api/kader/permintaan-pendampingan', $this->payloadMinat($m1));
        $res2->assertCreated()->assertJsonPath('data.status', 'menunggu')->assertJsonPath('data.fasilitator.id', $fas->id);

        // Tanpa Fasilitator memenuhi syarat -> belum_terhubung.
        $fas->facilitatorProfile->update(['kapasitas' => 1]);
        $kader3 = $this->buatKader('Kader 3');
        $this->beriHasilTes($kader3, [$m2->id]);
        $this->actingAs($fas)->postJson('/api/pendampingan/'.Pendampingan::where('kader_id', $kader->id)->firstOrFail()->id.'/terima')->assertOk();
        $this->actingAs($kader3)->postJson('/api/kader/permintaan-pendampingan', $this->payloadMinat($m2))
            ->assertCreated()->assertJsonPath('data.status', 'belum_terhubung')->assertJsonPath('data.fasilitator', null);

        // Kader memilih Fasilitator yang sudah penuh.
        $kader4 = $this->buatKader('Kader 4');
        $this->beriHasilTes($kader4, [$m1->id]);
        $this->actingAs($kader4)->postJson('/api/kader/permintaan-pendampingan', array_merge(
            $this->payloadMinat($m1),
            ['fasilitator_id' => $fas->id],
        ))->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    public function test_terima_kapasitas_membuat_siklus_dan_tolak(): void
    {
        $minatUtama = $this->buatMinat('Minat Terima');
        $minatLain = $this->buatMinat('Minat Dua');
        $fas = $this->buatFasilitator('Fas', 1);
        $kader = $this->buatKader();
        $this->buatKaderMinat($kader, $minatUtama);
        $p = $this->buatPendampingan($kader, $fas, 'menunggu');

        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/terima')
            ->assertOk()
            ->assertJsonPath('data.status', 'aktif')
            ->assertJsonPath('data.siklus_minat.0.status', 'aktif')
            ->assertJsonCount(1, 'data.siklus_minat');
        $this->assertSame(1, SiklusMinat::where('pendampingan_id', $p->id)->where('status', 'aktif')->count());
        $this->assertDatabaseHas('notifikasi', ['user_id' => $kader->id, 'jenis' => 'permintaan_diterima']);
        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/terima')
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');

        // Kapasitas penuh saat Fasilitator menerima -> belum_terhubung.
        $kader2 = $this->buatKader('Kader 2');
        $this->buatKaderMinat($kader2, $minatUtama);
        $p2 = $this->buatPendampingan($kader2, $fas, 'menunggu');
        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p2->id.'/terima')
            ->assertOk()->assertJsonPath('data.status', 'belum_terhubung')->assertJsonPath('data.fasilitator', null);

        // Tolak wajib alasan.
        $fas2 = $this->buatFasilitator('Fas 2', 5);
        $kader3 = $this->buatKader('Kader 3');
        $this->buatKaderMinat($kader3, $minatLain);
        $p3 = $this->buatPendampingan($kader3, $fas2, 'menunggu');
        $this->actingAs($fas2)->postJson('/api/pendampingan/'.$p3->id.'/tolak', [])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($fas2)->postJson('/api/pendampingan/'.$p3->id.'/tolak', ['alasan' => 'Tidak sesuai keahlian'])
            ->assertOk()->assertJsonPath('data.status', 'ditolak');
        $this->assertDatabaseHas('notifikasi', ['user_id' => $kader3->id, 'jenis' => 'permintaan_ditolak']);

        // Setelah ditolak, Kader dapat memilih Fasilitator lain dengan minat tersimpan.
        $fas3 = $this->buatFasilitator('Fas 3', 5);
        $res = $this->actingAs($kader3)->postJson('/api/kader/permintaan-pendampingan', ['fasilitator_id' => $fas3->id]);
        $res->assertCreated()->assertJsonPath('data.status', 'menunggu')->assertJsonCount(1, 'data.kader_minat');
        $this->assertSame(1, KaderMinat::where('kader_id', $kader3->id)->count());
        $this->assertSame(2, Pendampingan::where('kader_id', $kader3->id)->count());
    }

    public function test_penugasan_tiga_slot_kirim_revisi_terima_dan_siap_rujukan(): void
    {
        [$kader, $fas, $minat, $p, $siklus] = $this->siapkanPendampingan();
        $lain = $this->buatKader('Kader Lain');
        $pengajuan = fn (string $judul) => [
            'judul' => $judul,
            'instruksi' => 'Instruksi penugasan yang cukup panjang.',
            'hasil_diharapkan' => 'Hasil yang diharapkan jelas.',
            'tenggat' => now()->addDays(5)->toDateString(),
        ];

        for ($i = 1; $i <= 3; $i++) {
            $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/penugasan', $pengajuan('Penugasan '.$i))
                ->assertCreated()->assertJsonPath('data.slot', $i)->assertJsonPath('data.status', 'diberikan');
        }
        $this->assertDatabaseHas('notifikasi', ['user_id' => $kader->id, 'jenis' => 'penugasan_diberikan']);
        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/penugasan', $pengajuan('Penugasan keempat'))
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        $daftar = PenugasanKader::orderBy('slot')->get();
        $t1 = $daftar[0];
        $t2 = $daftar[1];
        $t3 = $daftar[2];

        // Hapus saat diberikan membebaskan slot, lalu buat ulang.
        $this->actingAs($lain)->deleteJson('/api/penugasan/'.$t3->id)->assertStatus(403);
        $this->actingAs($fas)->deleteJson('/api/penugasan/'.$t3->id)->assertNoContent();
        $this->assertSame(2, PenugasanKader::count());
        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/penugasan', $pengajuan('Penugasan pengganti ketiga'))
            ->assertCreated()->assertJsonPath('data.slot', 3);
        $t3 = PenugasanKader::where('slot', 3)->firstOrFail();

        // Tenggat lampau ditolak.
        $this->actingAs($fas)->patchJson('/api/penugasan/'.$t1->id, ['tenggat' => now()->subDay()->toDateString()])
            ->assertStatus(422);
        $this->actingAs($fas)->patchJson('/api/penugasan/'.$t1->id, ['judul' => 'Judul penugasan diperbarui'])
            ->assertOk()->assertJsonPath('data.judul', 'Judul penugasan diperbarui');

        // Kirim tanpa catatan -> 422; tautan tidak valid -> 422; valid -> dikumpulkan.
        $this->actingAs($kader)->postJson('/api/penugasan/'.$t1->id.'/kirim', ['catatan_kader' => 'pendek'])
            ->assertStatus(422);
        $this->actingAs($kader)->postJson('/api/penugasan/'.$t1->id.'/kirim', [
            'catatan_kader' => 'Catatan hasil penugasan yang valid.',
            'tautan_bukti' => 'bukan-url',
        ])->assertStatus(422);
        $this->actingAs($kader)->postJson('/api/penugasan/'.$t1->id.'/kirim', [
            'catatan_kader' => 'Catatan hasil penugasan yang valid.',
            'tautan_bukti' => 'https://contoh.test/bukti',
        ])->assertOk()->assertJsonPath('data.status', 'dikumpulkan');
        $this->assertDatabaseHas('notifikasi', ['user_id' => $fas->id, 'jenis' => 'penugasan_dikumpulkan']);

        // Setelah dikirim, Fasilitator tidak dapat menyunting/menghapus.
        $this->actingAs($fas)->patchJson('/api/penugasan/'.$t1->id, ['judul' => 'Tidak boleh diubah'])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');
        $this->actingAs($fas)->deleteJson('/api/penugasan/'.$t1->id)->assertStatus(409);
        $this->actingAs($fas)->postJson('/api/penugasan/'.$t1->id.'/minta-revisi', [])
            ->assertStatus(422);
        $this->actingAs($fas)->postJson('/api/penugasan/'.$t1->id.'/minta-revisi', ['umpan_balik' => 'Lengkapi bukti kegiatan'])
            ->assertOk()->assertJsonPath('data.status', 'revisi');
        $this->actingAs($kader)->postJson('/api/penugasan/'.$t1->id.'/kirim', [
            'catatan_kader' => 'Catatan hasil revisi yang valid.',
        ])->assertOk()->assertJsonPath('data.status', 'dikumpulkan');
        $this->actingAs($fas)->postJson('/api/penugasan/'.$t1->id.'/terima')->assertOk()->assertJsonPath('data.status', 'diterima');
        $this->actingAs($kader)->postJson('/api/penugasan/'.$t1->id.'/kirim', [
            'catatan_kader' => 'Mencoba mengubah setelah diterima.',
        ])->assertStatus(409);

        // Terima dua penugasan lain -> siap_rujukan.
        foreach ([$t2, $t3] as $t) {
            $this->actingAs($kader)->postJson('/api/penugasan/'.$t->id.'/kirim', [
                'catatan_kader' => 'Catatan hasil penugasan yang valid.',
            ])->assertOk();
            $this->actingAs($fas)->postJson('/api/penugasan/'.$t->id.'/terima')->assertOk();
        }
        $this->assertTrue((bool) KaderProfile::where('user_id', $kader->id)->value('siap_rujukan'));
        $this->actingAs($kader)->postJson('/api/penugasan/'.$t1->id.'/kirim', ['catatan_kader' => 'Sudah diterima.'])
            ->assertStatus(409);
        $this->actingAs($kader)->postJson('/api/pendampingan/'.$p->id.'/penugasan', $pengajuan('Kader tidak boleh'))
            ->assertStatus(403);
    }

    public function test_rujukan_privasi_catatan_pertemuan_refleksi_dan_pembatalan(): void
    {
        [$kader, $fas, $minat, $p, $siklus] = $this->siapkanPendampingan('Minat Rujukan');
        $mentor = $this->buatMentor('Mentor Pakar', [$minat->id], 'mentor.rahasia@test.id', '628999888777');
        $admin = $this->buatAdmin();

        $payload = [
            'mentor_id' => $mentor->id,
            'alasan_kebutuhan' => 'Butuh arahan praktis untuk pengembangan',
            'catatan_untuk_mentor' => 'Kader aktif dan cepat belajar',
            'persetujuan_kader' => true,
        ];

        // Belum siap rujukan -> 409 BELUM_SIAP_RUJUKAN.
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/rujukan', $payload)
            ->assertStatus(409)->assertJsonPath('code', 'BELUM_SIAP_RUJUKAN');
        KaderProfile::where('user_id', $kader->id)->update(['siap_rujukan' => true]);

        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/rujukan', array_merge($payload, ['persetujuan_kader' => false]))
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        $res = $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/rujukan', $payload);
        $res->assertCreated()->assertJsonPath('data.status', 'menunggu')->assertJsonPath('data.jumlah_catatan_pertemuan', 0);
        $r = RujukanMentor::firstOrFail();
        $this->assertDatabaseHas('notifikasi', ['user_id' => $mentor->id, 'jenis' => 'rujukan_baru']);

        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/rujukan', $payload)
            ->assertStatus(409);

        $mentorView = $this->actingAs($mentor)->getJson('/api/rujukan/'.$r->id)->assertOk()
            ->assertJsonPath('data.kader.nama', 'Kader')
            ->assertJsonMissingPath('data.contact_email')
            ->assertJsonMissingPath('data.contact_whatsapp')
            ->assertJsonMissingPath('data.refleksi');
        $mentorJson = $mentorView->getContent();
        $this->assertStringNotContainsString('NIM', $mentorJson);
        $this->assertStringNotContainsString('6281234567891', $mentorJson);

        $kaderRes = $this->actingAs($kader)->getJson('/api/rujukan/'.$r->id)->assertOk()
            ->assertJsonPath('data.mentor.nama', 'Mentor Pakar')
            ->assertJsonMissingPath('data.contact_email')
            ->assertJsonMissingPath('data.contact_whatsapp')
            ->assertJsonMissingPath('data.catatan_untuk_mentor');
        $kaderJson = $kaderRes->getContent();
        $this->assertStringNotContainsString('mentor.rahasia@test.id', $kaderJson);
        $this->assertStringNotContainsString('628999888777', $kaderJson);

        $this->actingAs($fas)->getJson('/api/rujukan/'.$r->id)->assertOk()
            ->assertJsonPath('data.contact_email', 'mentor.rahasia@test.id')
            ->assertJsonPath('data.contact_whatsapp', '628999888777');
        $this->actingAs($admin)->getJson('/api/rujukan/'.$r->id)->assertOk()
            ->assertJsonPath('data.contact_email', 'mentor.rahasia@test.id');

        // Refleksi sebelum rujukan selesai ditolak.
        $this->actingAs($kader)->putJson('/api/rujukan/'.$r->id.'/refleksi', [
            'isi' => 'Refleksi belum waktunya',
            'rencana_aksi' => [['tindakan' => 'Langkah pertama', 'tenggat' => now()->addDays(3)->toDateString()]],
        ])->assertStatus(409)->assertJsonPath('code', 'REFERRAL_NOT_DONE');

        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/pertemuan', [
            'tanggal_pertemuan' => now()->toDateString(),
            'catatan' => 'Belum boleh sebelum diterima.',
        ])->assertStatus(409);
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/tolak', [])->assertStatus(422);
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/terima')
            ->assertOk()->assertJsonPath('data.status', 'diterima');
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/terima')->assertStatus(409);

        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/selesai', ['catatan_hasil' => 'Selesai tanpa pertemuan'])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/pertemuan', [
            'tanggal_pertemuan' => now()->addDay()->toDateString(),
            'catatan' => 'Tanggal masa depan harus ditolak.',
        ])->assertStatus(422);
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/pertemuan', [
            'tanggal_pertemuan' => now()->toDateString(),
            'catatan' => 'Arahan pertama pertemuan mentor.',
            'tanggal_pertemuan_berikutnya' => now()->addWeek()->toDateString(),
        ])->assertCreated();
        $pertemuan1 = RujukanMentor::find($r->id)->catatanPertemuan()->first();
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/pertemuan', [
            'tanggal_pertemuan' => now()->toDateString(),
            'catatan' => 'Arahan kedua pertemuan mentor.',
        ])->assertCreated();
        $this->actingAs($mentor)->patchJson('/api/pertemuan/'.$pertemuan1->id, [
            'catatan' => 'Arahan pertama yang disunting.',
        ])->assertOk()->assertJsonPath('data.catatan', 'Arahan pertama yang disunting.');
        $this->assertNotNull($pertemuan1->fresh()->disunting_pada);

        $kaderView = $this->actingAs($kader)->getJson('/api/rujukan/'.$r->id)->assertOk()
            ->assertJsonCount(2, 'data.catatan_pertemuan')
            ->assertJsonMissingPath('data.contact_email');
        $this->assertStringNotContainsString('mentor.rahasia@test.id', $kaderView->getContent());
        $this->assertStringNotContainsString('628999888777', $kaderView->getContent());

        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/selesai', [])->assertStatus(422);
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/selesai', ['catatan_hasil' => 'Kader berhasil menyusun rencana'])
            ->assertOk()->assertJsonPath('data.status', 'selesai');
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/pertemuan', [
            'tanggal_pertemuan' => now()->toDateString(),
            'catatan' => 'Tidak boleh setelah selesai.',
        ])->assertStatus(409);

        // Refleksi & rencana aksi.
        $this->actingAs($kader)->putJson('/api/rujukan/'.$r->id.'/refleksi', [
            'isi' => 'Arahan jelas dan dapat diterapkan.',
            'rencana_aksi' => [],
        ])->assertStatus(422);
        $this->actingAs($kader)->putJson('/api/rujukan/'.$r->id.'/refleksi', [
            'isi' => 'Arahan jelas dan dapat diterapkan.',
            'rencana_aksi' => [['tindakan' => 'Langkah pertama', 'tenggat' => now()->subDay()->toDateString()]],
        ])->assertStatus(422);
        $this->actingAs($kader)->putJson('/api/rujukan/'.$r->id.'/refleksi', [
            'isi' => 'Arahan jelas dan dapat diterapkan.',
            'rencana_aksi' => [['tindakan' => 'Langkah pertama', 'tenggat' => now()->addDays(3)->toDateString()]],
        ])->assertOk()->assertJsonPath('data.rencana_aksi.0.tindakan', 'Langkah pertama');
        $this->assertDatabaseHas('notifikasi', ['user_id' => $fas->id, 'jenis' => 'refleksi_kader']);
        $this->assertSame(1, $r->refleksi()->count());

        // Rujukan kedua untuk pembatalan.
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/rujukan', [
            'mentor_id' => $mentor->id,
            'alasan_kebutuhan' => 'Rujukan ulang untuk pembatalan',
            'persetujuan_kader' => true,
        ])->assertCreated();
        $r2 = RujukanMentor::where('status', 'menunggu')->firstOrFail();
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r2->id.'/terima')->assertOk();
        $this->actingAs($fas)->postJson('/api/rujukan/'.$r2->id.'/batal', [])->assertStatus(422);
        $this->actingAs($fas)->postJson('/api/rujukan/'.$r2->id.'/batal', ['alasan' => 'Akan dirujuk ke Mentor lain'])
            ->assertOk()->assertJsonPath('data.status', 'dibatalkan');
        $this->actingAs($fas)->postJson('/api/rujukan/'.$r2->id.'/batal', ['alasan' => 'Sudah dibatalkan'])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');

        foreach (Notifikasi::where('user_id', $kader->id)->get() as $n) {
            $teks = $n->judul.' '.$n->pesan;
            $this->assertStringNotContainsString('mentor.rahasia@test.id', $teks);
            $this->assertStringNotContainsString('628999888777', $teks);
        }
    }

    public function test_asesmen_siklus_tinjauan_siklus_baru_dan_pengakhiran(): void
    {
        [$kader, $fas, $minat, $p, $siklus] = $this->siapkanPendampingan('Minat Asesmen');
        $kompetensi = $minat->kompetensi()->pluck('id')->all();
        $mentor = $this->buatMentor('Mentor', [$minat->id]);
        $admin = $this->buatAdmin();
        $lain = $this->buatKader('Kader Lain');

        $skorAwal = [
            ['kompetensi_id' => $kompetensi[0], 'skor' => 2],
            ['kompetensi_id' => $kompetensi[1], 'skor' => 3],
            ['kompetensi_id' => $kompetensi[2], 'skor' => 2],
        ];
        $this->actingAs($kader)->postJson('/api/siklus/'.$siklus->id.'/asesmen/awal', ['skor' => $skorAwal])
            ->assertCreated()->assertJsonPath('data.jenis', 'awal')->assertJsonPath('data.locked', false);
        $asesmen = Asesmen::firstOrFail();
        $this->actingAs($kader)->postJson('/api/siklus/'.$siklus->id.'/asesmen/awal', ['skor' => $skorAwal])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');
        $this->actingAs($kader)->postJson('/api/siklus/'.$siklus->id.'/asesmen/akhir', ['skor' => $skorAwal])
            ->assertStatus(409);

        $this->actingAs($kader)->patchJson('/api/asesmen/'.$asesmen->id, ['komentar' => 'Diperbarui'])
            ->assertOk()->assertJsonPath('data.komentar', 'Diperbarui');
        $this->travel(8)->days();
        $this->actingAs($kader)->patchJson('/api/asesmen/'.$asesmen->id, ['komentar' => 'Terlambat'])
            ->assertStatus(409)->assertJsonPath('code', 'ASSESSMENT_LOCKED');
        $this->travelBack();
        $this->actingAs($lain)->patchJson('/api/asesmen/'.$asesmen->id, ['komentar' => 'Lain'])->assertStatus(403);

        // Tinjauan belum siap.
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/tinjauan/buka')
            ->assertStatus(409)->assertJsonPath('code', 'REVIEW_NOT_READY');

        KaderProfile::where('user_id', $kader->id)->update(['siap_rujukan' => true]);
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/rujukan', [
            'mentor_id' => $mentor->id,
            'alasan_kebutuhan' => 'Kebutuhan rujukan sebelum tutup siklus',
            'persetujuan_kader' => true,
        ])->assertCreated();
        $r1 = RujukanMentor::firstOrFail();
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r1->id.'/terima')->assertOk();
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r1->id.'/pertemuan', [
            'tanggal_pertemuan' => now()->toDateString(),
            'catatan' => 'Catatan pertemuan singkat.',
        ])->assertCreated();
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r1->id.'/selesai', ['catatan_hasil' => 'Hasil bimbingan mentor'])
            ->assertOk();
        $this->actingAs($kader)->putJson('/api/rujukan/'.$r1->id.'/refleksi', [
            'isi' => 'Refleksi hasil bimbingan.',
            'rencana_aksi' => [['tindakan' => 'Langkah rencana aksi', 'tenggat' => now()->addDays(5)->toDateString()]],
        ])->assertOk();

        // Buka tinjauan berhasil.
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/tinjauan/buka')
            ->assertOk()->assertJsonPath('data.review_opened_at', fn ($v) => $v !== null);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $kader->id, 'jenis' => 'tinjauan_dibuka']);
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/tinjauan/buka')->assertStatus(409);

        // Tutup tanpa komentar 422; tanpa asesmen akhir -> konfirmasi dulu.
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/tinjauan/tutup', [])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        // Rujukan terbuka lain untuk diuji auto-cancel saat tutup siklus.
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/rujukan', [
            'mentor_id' => $mentor->id,
            'alasan_kebutuhan' => 'Rujukan tambahan yang akan dibatalkan sistem',
            'persetujuan_kader' => true,
        ])->assertCreated();
        $rTerbuka = RujukanMentor::where('status', 'menunggu')->firstOrFail();
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/tinjauan/tutup', [
            'komentar_tinjauan' => 'Menutup tanpa asesmen akhir',
        ])->assertStatus(409)->assertJsonPath('code', 'KONFIRMASI_DIPERLUKAN')
            ->assertJsonPath('meta.alasan', 'asesmen_akhir_belum_dikirim');
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/tinjauan/tutup', [
            'komentar_tinjauan' => 'Menutup tanpa asesmen akhir',
            'konfirmasi_tanpa_asesmen_akhir' => true,
        ])->assertOk()->assertJsonPath('data.status', 'selesai');
        $this->assertSame('dibatalkan', $rTerbuka->fresh()->status);
        $this->assertSame('siklus minat ditutup', $rTerbuka->fresh()->alasan_pembatalan);

        // Siklus baru untuk minat sama tanpa penugasan baru.
        $km = $siklus->kaderMinat;
        $this->actingAs($kader)->postJson('/api/kader/minat/'.$km->id.'/siklus')
            ->assertCreated()->assertJsonPath('data.status', 'aktif');
        $this->actingAs($kader)->postJson('/api/kader/minat/'.$km->id.'/siklus')
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');
        $this->assertSame(2, SiklusMinat::where('kader_minat_id', $km->id)->count());
        $this->assertSame(0, PenugasanKader::where('pendampingan_id', $p->id)->count());
        $this->assertTrue((bool) KaderProfile::where('user_id', $kader->id)->value('siap_rujukan'));

        // Siklus baru: asesmen awal, rujukan selesai + refleksi, asesmen akhir, tutup dengan perbandingan.
        $siklusBaru = SiklusMinat::where('kader_minat_id', $km->id)->where('status', 'aktif')->firstOrFail();
        $this->actingAs($kader)->postJson('/api/siklus/'.$siklusBaru->id.'/asesmen/awal', ['skor' => $skorAwal])->assertCreated();
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklusBaru->id.'/rujukan', [
            'mentor_id' => $mentor->id,
            'alasan_kebutuhan' => 'Rujukan siklus baru',
            'persetujuan_kader' => true,
        ])->assertCreated();
        $r2 = RujukanMentor::where('status', 'menunggu')->firstOrFail();
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r2->id.'/terima')->assertOk();
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r2->id.'/pertemuan', [
            'tanggal_pertemuan' => now()->toDateString(),
            'catatan' => 'Catatan pertemuan siklus baru.',
        ])->assertCreated();
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r2->id.'/selesai', ['catatan_hasil' => 'Hasil siklus baru'])->assertOk();
        $this->actingAs($kader)->putJson('/api/rujukan/'.$r2->id.'/refleksi', [
            'isi' => 'Refleksi siklus baru.',
            'rencana_aksi' => [['tindakan' => 'Langkah siklus baru', 'tenggat' => now()->addDays(5)->toDateString()]],
        ])->assertOk();
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklusBaru->id.'/tinjauan/buka')->assertOk();
        $skorAkhir = [
            ['kompetensi_id' => $kompetensi[0], 'skor' => 4],
            ['kompetensi_id' => $kompetensi[1], 'skor' => 3],
            ['kompetensi_id' => $kompetensi[2], 'skor' => 1],
        ];
        $this->actingAs($kader)->postJson('/api/siklus/'.$siklusBaru->id.'/asesmen/akhir', ['skor' => $skorAkhir])->assertCreated();
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklusBaru->id.'/tinjauan/tutup', [
            'komentar_tinjauan' => 'Perkembangan kader baik',
        ])->assertOk();
        $detail = $this->actingAs($kader)->getJson('/api/pendampingan/'.$p->id)->assertOk();
        $siklusData = collect($detail->json('data.siklus_minat'))->firstWhere('id', $siklusBaru->id);
        $this->assertSame(2, $siklusData['asesmen']['perbandingan'][0]['selisih']);
        $this->assertTrue($siklusData['asesmen']['perbandingan'][0]['meningkat']);

        // Admin mengakhiri pendampingan dengan siklus aktif -> rujukan terbuka dibatalkan, data terkunci.
        $siklusAktif = SiklusMinat::create([
            'pendampingan_id' => $p->id,
            'kader_id' => $kader->id,
            'kader_minat_id' => $km->id,
            'minat_id' => $minat->id,
            'status' => 'aktif',
            'active_at' => now(),
        ]);
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklusAktif->id.'/rujukan', [
            'mentor_id' => $mentor->id,
            'alasan_kebutuhan' => 'Rujukan untuk diakhiri sistem',
            'persetujuan_kader' => true,
        ])->assertCreated();
        $this->actingAs($kader)->postJson('/api/admin/pendampingan/'.$p->id.'/akhiri', ['alasan' => 'Tidak boleh'])
            ->assertStatus(403);
        $this->actingAs($admin)->postJson('/api/admin/pendampingan/'.$p->id.'/akhiri', [])
            ->assertStatus(422);
        $this->actingAs($admin)->postJson('/api/admin/pendampingan/'.$p->id.'/akhiri', ['alasan' => 'Kader berhenti aktif'])
            ->assertOk()->assertJsonPath('data.status', 'diakhiri');
        $this->assertSame('diakhiri', $siklusAktif->fresh()->status);
        $this->actingAs($kader)->postJson('/api/kader/minat/'.$km->id.'/siklus')
            ->assertStatus(409);
    }

    public function test_admin_menugaskan_mengalihkan_membatalkan_dan_mengakhiri(): void
    {
        $admin = $this->buatAdmin();
        $kader = $this->buatKader();
        $minat = $this->buatMinat('Minat Admin');
        $km = $this->buatKaderMinat($kader, $minat);
        $fas1 = $this->buatFasilitator('Fas 1', 5);
        $fas2 = $this->buatFasilitator('Fas 2', 5);
        $mentor = $this->buatMentor('Mentor', [$minat->id]);
        $p = $this->buatPendampingan($kader, null, 'belum_terhubung');

        $this->actingAs($admin)->postJson('/api/admin/pendampingan/'.$p->id.'/tugaskan', [
            'fasilitator_id' => $fas1->id,
            'catatan_admin' => 'Ditugaskan manual',
        ])->assertOk()->assertJsonPath('data.status', 'aktif')->assertJsonPath('data.fasilitator.id', $fas1->id);
        $this->assertDatabaseHas('catatan_audit', ['aksi' => 'tugaskan_fasilitator', 'entitas_id' => $p->id]);
        $this->assertSame(1, SiklusMinat::where('pendampingan_id', $p->id)->count());

        // Siapkan rujukan untuk diuji pengalihan.
        $siklus = SiklusMinat::where('pendampingan_id', $p->id)->firstOrFail();
        KaderProfile::where('user_id', $kader->id)->update(['siap_rujukan' => true]);
        $this->actingAs($fas1)->postJson('/api/siklus/'.$siklus->id.'/rujukan', [
            'mentor_id' => $mentor->id,
            'alasan_kebutuhan' => 'Butuh arahan Mentor',
            'persetujuan_kader' => true,
        ])->assertCreated();
        $rujukan = RujukanMentor::firstOrFail();

        $this->actingAs($admin)->postJson('/api/admin/pendampingan/'.$p->id.'/alihkan', [
            'fasilitator_id' => $fas1->id,
            'alasan' => 'Fasilitator sama',
        ])->assertStatus(422);
        $this->actingAs($admin)->postJson('/api/admin/pendampingan/'.$p->id.'/alihkan', [
            'fasilitator_id' => $fas2->id,
            'alasan' => 'Beban Fasilitator pertama penuh',
        ])->assertOk()->assertJsonPath('data.fasilitator.id', $fas2->id);
        $this->assertDatabaseHas('pendampingan_riwayat', [
            'pendampingan_id' => $p->id, 'jenis' => 'penugasan',
            'fasilitator_asal' => $fas1->id, 'fasilitator_tujuan' => $fas2->id,
        ]);
        $this->actingAs($fas1)->getJson('/api/pendampingan/'.$p->id)->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');
        $this->actingAs($fas1)->getJson('/api/rujukan/'.$rujukan->id)->assertStatus(403);
        $this->actingAs($fas2)->getJson('/api/pendampingan/'.$p->id)->assertOk()->assertJsonPath('data.fasilitator.id', $fas2->id);

        $this->actingAs($admin)->postJson('/api/admin/pendampingan/'.$p->id.'/akhiri', [])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($admin)->postJson('/api/admin/pendampingan/'.$p->id.'/akhiri', [
            'alasan' => 'Pendampingan dihentikan lebih awal',
        ])->assertOk()->assertJsonPath('data.status', 'diakhiri');
        $this->assertSame('dibatalkan', $rujukan->fresh()->status);
        $this->assertSame('pendampingan diakhiri', $rujukan->fresh()->alasan_pembatalan);

        $p2 = $this->buatPendampingan($kader, $fas1, 'belum_terhubung');
        $this->actingAs($admin)->postJson('/api/admin/pendampingan/'.$p2->id.'/batalkan', [
            'alasan' => 'Kader tidak aktif',
        ])->assertOk()->assertJsonPath('data.status', 'dibatalkan');
        $this->assertDatabaseHas('catatan_audit', ['aksi' => 'batalkan_permintaan', 'entitas_id' => $p2->id]);
        $this->actingAs($kader)->postJson('/api/pendampingan/'.$p2->id.'/batalkan')->assertStatus(409);
    }

    public function test_sesi_dan_refleksi_sesi(): void
    {
        [$kader, $fas, , $p] = $this->siapkanPendampingan();
        $lain = $this->buatKader('Kader Lain');

        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/sesi', [
            'tanggal_sesi' => now()->addDay()->toDateString(),
            'moda' => 'luring',
            'topik' => 'Topik sesi pertama',
            'catatan_pembahasan' => 'Catatan pembahasan yang cukup panjang.',
        ])->assertStatus(422);

        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/sesi', [
            'tanggal_sesi' => now()->toDateString(),
            'moda' => 'luring',
            'topik' => 'Topik sesi pertama',
            'catatan_pembahasan' => 'Catatan pembahasan yang cukup panjang.',
            'tindak_lanjut' => 'Latihan mandiri',
            'tanggal_sesi_berikutnya' => now()->addDays(7)->toDateString(),
        ])->assertCreated()->assertJsonPath('data.topik', 'Topik sesi pertama');
        $sesi = CatatanSesi::firstOrFail();
        $this->actingAs($fas)->patchJson('/api/sesi/'.$sesi->id, ['topik' => 'Topik sesi disunting'])
            ->assertOk()->assertJsonPath('data.topik', 'Topik sesi disunting')
            ->assertJsonPath('data.moda', 'luring');
        $this->assertNotNull($sesi->fresh()->disunting_pada);
        $this->assertDatabaseHas('catatan_audit', ['aksi' => 'sunting_sesi', 'entitas_id' => $sesi->id]);

        $this->actingAs($kader)->putJson('/api/sesi/'.$sesi->id.'/refleksi', ['isi' => 'Refleksi pertama'])
            ->assertOk()->assertJsonPath('data.isi', 'Refleksi pertama');
        $this->actingAs($kader)->putJson('/api/sesi/'.$sesi->id.'/refleksi', ['isi' => 'Refleksi diperbarui'])
            ->assertOk()->assertJsonPath('data.isi', 'Refleksi diperbarui');
        $this->assertSame(1, $sesi->refleksi()->count());
        $this->actingAs($lain)->putJson('/api/sesi/'.$sesi->id.'/refleksi', ['isi' => 'Refleksi lain'])->assertStatus(403);
        $this->actingAs($kader)->postJson('/api/pendampingan/'.$p->id.'/sesi', [])->assertStatus(403);
    }

    public function test_fasilitator_dipilih_berdasarkan_cakupan_rumpun(): void
    {
        $mEnt = $this->buatMinat('Minat Ent', 'entrepreneur');
        $mPol = $this->buatMinat('Minat Pol', 'politisi');
        $mAka = $this->buatMinat('Minat Aka', 'akademisi');
        $fasEnt = $this->buatFasilitator('Fas Ent', 5, ['entrepreneur']);
        $fasPol = $this->buatFasilitator('Fas Pol', 5, ['politisi']);
        $fasDua = $this->buatFasilitator('Fas Ent Pol', 5, ['entrepreneur', 'politisi']);

        $kader = $this->buatKader('Kader Cakupan');
        $this->beriHasilTes($kader, [$mEnt->id]);
        $semua = collect($this->actingAs($kader)->getJson('/api/kader/fasilitator-tersedia')->assertOk()->json('data'));
        $this->assertEqualsCanonicalizing([$fasEnt->id, $fasPol->id, $fasDua->id], $semua->pluck('id')->all());
        $this->assertSame(['entrepreneur', 'politisi'], $semua->firstWhere('id', $fasDua->id)['rumpun']);

        $payload = fn (Minat $minat, ?string $fasId = null) => array_merge([
            'minat' => [
                'minat_id' => $minat->id,
                'motivasi' => 'Motivasi untuk '.$minat->nama,
                'tujuan_awal' => ['Tujuan awal satu'],
            ],
        ], $fasId ? ['fasilitator_id' => $fasId] : []);

        $this->actingAs($kader)->postJson('/api/kader/permintaan-pendampingan', $payload($mEnt, $fasPol->id))
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertDatabaseCount('kader_minat', 0);

        $this->actingAs($kader)->postJson('/api/kader/permintaan-pendampingan', $payload($mEnt, $fasEnt->id))
            ->assertCreated()->assertJsonPath('data.status', 'menunggu')->assertJsonPath('data.fasilitator.id', $fasEnt->id);

        $kaderAka = $this->buatKader('Kader Akademisi');
        $this->beriHasilTes($kaderAka, [$mAka->id]);
        $this->actingAs($kaderAka)->postJson('/api/kader/permintaan-pendampingan', $payload($mAka))
            ->assertCreated()->assertJsonPath('data.status', 'belum_terhubung')->assertJsonPath('data.fasilitator', null);

        $kaderPol = $this->buatKader('Kader Politisi');
        $this->beriHasilTes($kaderPol, [$mPol->id]);
        $res = $this->actingAs($kaderPol)->postJson('/api/kader/permintaan-pendampingan', $payload($mPol));
        $res->assertCreated()->assertJsonPath('data.status', 'menunggu');
        $this->assertContains($res->json('data.fasilitator.id'), [$fasPol->id, $fasDua->id]);

        $kaderEnt = $this->buatKader('Kader Ent');
        $this->beriHasilTes($kaderEnt, [$mEnt->id]);
        $this->actingAs($kaderEnt)->postJson('/api/kader/permintaan-pendampingan', $payload($mEnt, $fasPol->id))
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    public function test_rujukan_menerima_mentor_satu_rumpun_dan_prioritas_minat_sama(): void
    {
        $kader = $this->buatKader();
        $mPol1 = $this->buatMinat('Advokasi Uji', 'politisi');
        $mPol2 = $this->buatMinat('Kebijakan Uji', 'politisi');
        $mAka = $this->buatMinat('Akademik Uji', 'akademisi');
        $km = $this->buatKaderMinat($kader, $mPol1);
        $fas = $this->buatFasilitator('Fas Uji', 5);
        $p = $this->buatPendampingan($kader, $fas, 'aktif');
        $siklus = $this->buatSiklus($p, $km);
        KaderProfile::where('user_id', $kader->id)->update(['siap_rujukan' => true]);
        $mentorRumpun = $this->buatMentor('A Mentor Satu Rumpun', [$mPol2->id]);
        $mentorSama = $this->buatMentor('Z Mentor Minat Sama', [$mPol1->id]);
        $mentorBeda = $this->buatMentor('M Mentor Beda Rumpun', [$mAka->id]);

        $detail = $this->actingAs($fas)->getJson('/api/pendampingan/'.$p->id)->assertOk();
        $siklusData = collect($detail->json('data.siklus_minat'))->firstWhere('id', $siklus->id);
        $this->assertCount(2, $siklusData['mentor_tersedia']);
        $this->assertSame($mentorSama->id, $siklusData['mentor_tersedia'][0]['id']);
        $this->assertTrue($siklusData['mentor_tersedia'][0]['minat_sama']);
        $this->assertSame($mentorRumpun->id, $siklusData['mentor_tersedia'][1]['id']);
        $this->assertFalse($siklusData['mentor_tersedia'][1]['minat_sama']);
        $this->assertSame(['politisi'], $siklusData['mentor_tersedia'][1]['rumpun']);
        $this->assertNotContains($mentorBeda->id, collect($siklusData['mentor_tersedia'])->pluck('id')->all());

        $dataRujukan = [
            'alasan_kebutuhan' => 'Butuh arahan pengembangan minat',
            'persetujuan_kader' => true,
        ];
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/rujukan', array_merge($dataRujukan, [
            'mentor_id' => $mentorBeda->id,
        ]))->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($fas)->postJson('/api/siklus/'.$siklus->id.'/rujukan', array_merge($dataRujukan, [
            'mentor_id' => $mentorRumpun->id,
        ]))->assertCreated()->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.mentor.nama', 'A Mentor Satu Rumpun');
    }

    public function test_admin_tugaskan_dan_terima_menghormati_cakupan_rumpun(): void
    {
        $admin = $this->buatAdmin();
        $mEnt = $this->buatMinat('Minat Ent Admin', 'entrepreneur');
        $kader = $this->buatKader('Kader Admin');
        $this->buatKaderMinat($kader, $mEnt);
        $fasPenuh = $this->buatFasilitator('Fas Penuh', 10);
        $fasPol = $this->buatFasilitator('Fas Pol', 5, ['politisi']);
        $fasEnt = $this->buatFasilitator('Fas Ent', 5, ['entrepreneur']);
        $p = $this->buatPendampingan($kader, null, 'belum_terhubung');

        $detail = $this->actingAs($admin)->getJson('/api/pendampingan/'.$p->id)->assertOk();
        $tersedia = collect($detail->json('data.fasilitator_tersedia'))->pluck('id')->all();
        $this->assertContains($fasEnt->id, $tersedia);
        $this->assertContains($fasPenuh->id, $tersedia);
        $this->assertNotContains($fasPol->id, $tersedia);

        $this->actingAs($admin)->postJson('/api/admin/pendampingan/'.$p->id.'/tugaskan', [
            'fasilitator_id' => $fasPol->id,
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame('belum_terhubung', $p->fresh()->status);

        $kader2 = $this->buatKader('Kader Kedua');
        $this->buatKaderMinat($kader2, $mEnt);
        $p2 = $this->buatPendampingan($kader2, $fasEnt, 'menunggu');
        $this->actingAs($admin)->patchJson('/api/admin/fasilitator/'.$fasEnt->id, [
            'kapasitas' => 5,
            'rumpun' => ['politisi'],
        ])->assertOk();
        $this->actingAs($fasEnt)->postJson('/api/pendampingan/'.$p2->id.'/terima')
            ->assertOk()->assertJsonPath('data.status', 'belum_terhubung')->assertJsonPath('data.fasilitator', null);
    }
}
