<?php

namespace Tests\Feature;

use App\Models\Asesmen;
use App\Models\CatatanSesi;
use App\Models\Notifikasi;
use App\Models\Pendampingan;
use App\Models\RujukanMentor;
use App\Models\TujuanPengembangan;
use Tests\TestCase;

class ApiAlurTest extends TestCase
{
    private function siapkanPendampingan(string $namaMinat = 'Minat Api'): array
    {
        $kader = $this->buatKader();
        $minat = $this->buatMinat($namaMinat, 'akademisi', ['Kompetensi 1', 'Kompetensi 2', 'Kompetensi 3']);
        $fas = $this->buatFasilitator('Fas Api', 5, [$minat->id]);
        $p = $this->aktifkanPendampingan($kader, $fas, $minat);

        return [$kader, $fas, $minat, $p];
    }

    private function payloadMinat(array $minat, array $extra = []): array
    {
        return ['minat' => array_map(fn ($m) => array_merge([
            'minat_id' => $m->id,
            'motivasi' => 'Motivasi untuk '.$m->nama,
            'tujuan_awal' => ['Tujuan awal pertama'],
        ], $extra), $minat)];
    }

    public function test_katalog_onboarding_fasilitator_tersedia_dan_permintaan_minat(): void
    {
        $kader = $this->buatKader();
        $m1 = $this->buatMinat('Minat Alpha', 'entrepreneur');
        $m2 = $this->buatMinat('Minat Beta', 'politisi');
        $this->buatMinat('Minat Nonaktif', 'akademisi', ['K1', 'K2', 'K3'], 'nonaktif');
        $fas = $this->buatFasilitator('Fas', 5, [$m1->id, $m2->id]);

        $this->actingAs($kader)->getJson('/api/minat')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nama', 'Minat Alpha')
            ->assertJsonPath('data.0.kompetensi.0.nama', 'Kompetensi A')
            ->assertJsonStructure(['data' => [['id', 'nama', 'deskripsi', 'rumpun', 'rumpun_label', 'kompetensi']]]);

        $this->actingAs($kader)->getJson('/api/kader/fasilitator-tersedia?minat_ids[]='.$m1->id)
            ->assertOk()
            ->assertJsonPath('data.'.$m1->id.'.0.id', $fas->id)
            ->assertJsonPath('data.'.$m1->id.'.0.beban_aktif', 0);

        $res = $this->actingAs($kader)->postJson('/api/kader/permintaan-minat', $this->payloadMinat([$m1, $m2]));
        $res->assertCreated()->assertJsonCount(2, 'data')->assertJsonPath('data.0.status', 'menunggu');
        $this->assertSame(2, Pendampingan::count());
        $this->assertDatabaseCount('notifikasi', 2);

        $this->actingAs($kader)->postJson('/api/kader/permintaan-minat', $this->payloadMinat([$m1]))
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');
        $this->assertSame(2, Pendampingan::count());

        $this->actingAs($kader)->postJson('/api/kader/permintaan-minat', ['minat' => []])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    public function test_tanpa_fasilitator_dan_batas_minat_ketiga_dan_pilihan_fasilitator(): void
    {
        $m1 = $this->buatMinat('Minat 1');
        $m2 = $this->buatMinat('Minat 2');
        $m3 = $this->buatMinat('Minat 3');
        $fas = $this->buatFasilitator('Fas Tunggal', 10, [$m1->id, $m2->id, $m3->id]);
        $kader = $this->buatKader();
        $kaderLain = $this->buatKader('Kader Lain');

        $this->actingAs($kader)->postJson('/api/kader/permintaan-minat', $this->payloadMinat([$m1, $m2, $m3]))
            ->assertCreated();
        $this->assertSame('menunggu', Pendampingan::where('minat_id', $m1->id)->firstOrFail()->status);
        $this->assertSame('menunggu', Pendampingan::where('minat_id', $m2->id)->firstOrFail()->status);
        $this->assertSame('belum_terhubung', Pendampingan::where('minat_id', $m3->id)->firstOrFail()->status);

        $m4 = $this->buatMinat('Minat 4');
        $this->actingAs($kaderLain)->postJson('/api/kader/permintaan-minat', $this->payloadMinat([$m4]))
            ->assertCreated()->assertJsonPath('data.0.status', 'belum_terhubung');

        $kader3 = $this->buatKader('Kader 3');
        $payload = $this->payloadMinat([$m1, $m2, $m3]);
        foreach ($payload['minat'] as &$item) {
            $item['fasilitator_id'] = $fas->id;
        }
        $this->actingAs($kader3)->postJson('/api/kader/permintaan-minat', $payload)
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame(0, Pendampingan::where('kader_id', $kader3->id)->count());
    }

    public function test_terima_tolak_kapasitas_dan_konflik(): void
    {
        $kader = $this->buatKader();
        $minat = $this->buatMinat('Minat Terima');
        $fas = $this->buatFasilitator('Fas', 5, [$minat->id]);
        $p = $this->buatPendampingan($kader, $fas, $minat, 'menunggu');

        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/terima')
            ->assertOk()
            ->assertJsonPath('data.status', 'aktif')
            ->assertJsonPath('data.rencana_status', 'draf');
        $this->assertDatabaseHas('notifikasi', ['user_id' => $kader->id, 'jenis' => 'permintaan_diterima']);
        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/terima')
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');

        $kader2 = $this->buatKader('Kader 2');
        $minat2 = $this->buatMinat('Minat Tolak');
        $p2 = $this->buatPendampingan($kader2, $fas, $minat2, 'menunggu');
        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p2->id.'/tolak', [])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p2->id.'/tolak', ['alasan' => 'Tidak sesuai keahlian'])
            ->assertOk()->assertJsonPath('data.status', 'ditolak');
        $this->assertDatabaseHas('notifikasi', ['user_id' => $kader2->id, 'jenis' => 'permintaan_ditolak']);

        $fasPenuh = $this->buatFasilitator('Fas Penuh', 1, [$minat->id]);
        $k3 = $this->buatKader('K3');
        $k4 = $this->buatKader('K4');
        $pa = $this->buatPendampingan($k3, $fasPenuh, $minat, 'menunggu');
        $pb = $this->buatPendampingan($k4, $fasPenuh, $minat, 'menunggu');
        $this->actingAs($fasPenuh)->postJson('/api/pendampingan/'.$pa->id.'/terima')->assertOk()->assertJsonPath('data.status', 'aktif');
        $this->actingAs($fasPenuh)->postJson('/api/pendampingan/'.$pb->id.'/terima')
            ->assertOk()->assertJsonPath('data.status', 'belum_terhubung')->assertJsonPath('data.fasilitator', null);
    }

    public function test_admin_menugaskan_mengalihkan_membatalkan_dan_mengakhiri(): void
    {
        $admin = $this->buatAdmin();
        $kader = $this->buatKader();
        $minat = $this->buatMinat('Minat Admin');
        $fas1 = $this->buatFasilitator('Fas 1', 5, [$minat->id]);
        $fas2 = $this->buatFasilitator('Fas 2', 5, [$minat->id]);
        $mentor = $this->buatMentor('Mentor', [$minat->id]);
        $p = $this->buatPendampingan($kader, null, $minat, 'belum_terhubung');

        $this->actingAs($admin)->postJson('/api/admin/pendampingan/'.$p->id.'/tugaskan', [
            'fasilitator_id' => $fas1->id,
            'catatan_admin' => 'Ditugaskan manual',
        ])->assertOk()->assertJsonPath('data.status', 'aktif')->assertJsonPath('data.fasilitator.id', $fas1->id);
        $this->assertDatabaseHas('catatan_audit', ['aksi' => 'tugaskan_fasilitator', 'entitas_id' => $p->id]);

        $this->actingAs($fas1)->postJson('/api/pendampingan/'.$p->id.'/rujukan', [
            'mentor_id' => $mentor->id,
            'alasan_kebutuhan' => 'Butuh arahan Mentor',
            'persetujuan_kader' => true,
        ])->assertCreated();
        $rujukan = RujukanMentor::firstOrFail();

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
        $this->assertSame('pendampingan ditutup', $rujukan->fresh()->alasan_pembatalan);

        $p2 = $this->buatPendampingan($kader, $fas1, $minat, 'belum_terhubung');
        $this->actingAs($admin)->postJson('/api/admin/pendampingan/'.$p2->id.'/batalkan', [
            'alasan' => 'Kader tidak aktif',
        ])->assertOk()->assertJsonPath('data.status', 'dibatalkan');
        $this->assertDatabaseHas('catatan_audit', ['aksi' => 'batalkan_permintaan', 'entitas_id' => $p2->id]);

        $this->actingAs($kader)->postJson('/api/pendampingan/'.$p2->id.'/batalkan')->assertStatus(409);
    }

    public function test_rencana_sesi_dan_refleksi(): void
    {
        [$kader, $fas, $minat, $p] = $this->siapkanPendampingan();
        $lain = $this->buatKader('Kader Lain');
        $besok = now()->addDays(5)->toDateString();

        $this->actingAs($kader)->postJson('/api/pendampingan/'.$p->id.'/rencana/tujuan', [
            'judul' => 'Menyusun rencana belajar',
            'indikator_keberhasilan' => 'Rencana belajar selesai dan ditinjau',
            'tanggal_target' => $besok,
        ])->assertCreated()->assertJsonPath('data.status', 'terbuka');
        $tujuan = TujuanPengembangan::firstOrFail();
        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/rencana/tujuan', [
            'judul' => 'Mengikuti pelatihan dasar',
            'indikator_keberhasilan' => 'Sertifikat pelatihan diperoleh',
            'tanggal_target' => $besok,
        ])->assertCreated();

        $this->actingAs($kader)->postJson('/api/rencana/'.$p->rencana->id.'/terbitkan')->assertStatus(403);
        $this->actingAs($fas)->postJson('/api/rencana/'.$p->rencana->id.'/terbitkan')
            ->assertOk()->assertJsonPath('data.status', 'aktif');
        $this->assertDatabaseHas('notifikasi', ['user_id' => $kader->id, 'jenis' => 'rencana_diterbitkan']);

        $this->actingAs($fas)->patchJson('/api/tujuan/'.$tujuan->id, ['judul' => 'Judul diubah setelah terbit'])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');
        $this->actingAs($fas)->patchJson('/api/tujuan/'.$tujuan->id, [
            'tanggal_target' => now()->addDays(6)->toDateString(),
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($fas)->patchJson('/api/tujuan/'.$tujuan->id, [
            'tanggal_target' => now()->addDays(6)->toDateString(),
            'alasan' => 'Penyesuaian jadwal kegiatan',
        ])->assertOk()->assertJsonPath('data.tanggal_target', now()->addDays(6)->toDateString());
        $this->assertDatabaseHas('tujuan_riwayat', ['tujuan_id' => $tujuan->id, 'jenis' => 'tanggal']);

        $this->actingAs($kader)->patchJson('/api/tujuan/'.$tujuan->id, ['status' => 'tercapai'])->assertStatus(403);
        $this->actingAs($fas)->patchJson('/api/tujuan/'.$tujuan->id, ['status' => 'tercapai'])
            ->assertOk()->assertJsonPath('data.status', 'tercapai');
        $this->actingAs($kader)->deleteJson('/api/tujuan/'.$tujuan->id)->assertStatus(409);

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

    public function test_rujukan_privasi_kontak_dan_transisi(): void
    {
        [$kader, $fas, $minat, $p] = $this->siapkanPendampingan('Minat Rujukan');
        $mentor = $this->buatMentor('Mentor Pakar', [$minat->id], 'mentor.rahasia@test.id', '628999888777');
        $admin = $this->buatAdmin();

        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/rujukan', [
            'mentor_id' => $mentor->id,
            'alasan_kebutuhan' => 'Butuh arahan praktis untuk pengembangan',
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        $res = $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/rujukan', [
            'mentor_id' => $mentor->id,
            'alasan_kebutuhan' => 'Butuh arahan praktis untuk pengembangan',
            'catatan_untuk_mentor' => 'Kader aktif dan cepat belajar',
            'persetujuan_kader' => true,
        ]);
        $res->assertCreated()->assertJsonPath('data.status', 'menunggu');
        $r = RujukanMentor::firstOrFail();
        $this->assertDatabaseHas('notifikasi', ['user_id' => $mentor->id, 'jenis' => 'rujukan_baru']);

        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/rujukan', [
            'mentor_id' => $mentor->id,
            'alasan_kebutuhan' => 'Rujukan kedua ke Mentor yang sama',
            'persetujuan_kader' => true,
        ])->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');

        $this->actingAs($mentor)->getJson('/api/rujukan/'.$r->id)->assertOk()
            ->assertJsonPath('data.kader.nama', 'Kader')
            ->assertJsonMissingPath('data.contact_email')
            ->assertJsonMissingPath('data.contact_whatsapp');
        $mentorJson = $this->actingAs($mentor)->getJson('/api/rujukan/'.$r->id)->getContent();
        $this->assertStringNotContainsString('NIM', $mentorJson);
        $this->assertStringNotContainsString('6281234567891', $mentorJson);

        $kaderRes = $this->actingAs($kader)->getJson('/api/rujukan/'.$r->id)->assertOk()
            ->assertJsonPath('data.mentor.nama', 'Mentor Pakar')
            ->assertJsonMissingPath('data.contact_email')
            ->assertJsonMissingPath('data.contact_whatsapp')
            ->assertJsonMissingPath('data.catatan_pendampingan')
            ->assertJsonMissingPath('data.catatan_untuk_mentor');
        $kaderJson = $kaderRes->getContent();
        $this->assertStringNotContainsString('mentor.rahasia@test.id', $kaderJson);
        $this->assertStringNotContainsString('628999888777', $kaderJson);

        $this->actingAs($fas)->getJson('/api/rujukan/'.$r->id)->assertOk()
            ->assertJsonPath('data.contact_email', 'mentor.rahasia@test.id')
            ->assertJsonPath('data.contact_whatsapp', '628999888777');
        $this->actingAs($admin)->getJson('/api/rujukan/'.$r->id)->assertOk()
            ->assertJsonPath('data.contact_email', 'mentor.rahasia@test.id');

        $this->actingAs($mentor)->patchJson('/api/rujukan/'.$r->id.'/catatan', ['catatan_pendampingan' => 'Belum diterima'])->assertStatus(409);
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/terima')
            ->assertOk()->assertJsonPath('data.status', 'diterima');
        $this->assertDatabaseHas('notifikasi', ['user_id' => $kader->id, 'jenis' => 'rujukan_diterima']);
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/terima')->assertStatus(409);
        $this->actingAs($mentor)->patchJson('/api/rujukan/'.$r->id.'/catatan', ['catatan_pendampingan' => 'Catatan internal rahasia'])
            ->assertOk()->assertJsonPath('data.catatan_pendampingan', 'Catatan internal rahasia');
        $this->actingAs($kader)->getJson('/api/rujukan/'.$r->id)->assertOk()
            ->assertJsonMissingPath('data.catatan_pendampingan')
            ->assertJsonMissingPath('data.contact_email');

        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/selesai', [])->assertStatus(422);
        $this->actingAs($mentor)->postJson('/api/rujukan/'.$r->id.'/selesai', ['catatan_hasil' => 'Kader berhasil menyusun rencana'])
            ->assertOk()->assertJsonPath('data.status', 'selesai');
        $this->actingAs($kader)->getJson('/api/rujukan/'.$r->id)->assertOk()
            ->assertJsonPath('data.catatan_hasil', 'Kader berhasil menyusun rencana')
            ->assertJsonMissingPath('data.contact_email');
        $this->actingAs($kader)->putJson('/api/rujukan/'.$r->id.'/refleksi', ['isi' => 'Arahan jelas'])->assertOk();
        $this->assertSame(1, $r->refleksi()->count());

        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/rujukan', [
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

    public function test_asesmen_tinjauan_pertumbuhan_dan_pengakhiran(): void
    {
        [$kader, $fas, $minat, $p] = $this->siapkanPendampingan('Minat Asesmen');
        $kompetensi = $minat->kompetensi()->pluck('id')->all();
        $mentor = $this->buatMentor('Mentor', [$minat->id]);
        $admin = $this->buatAdmin();
        $lain = $this->buatKader('Kader Lain');

        $skorAwal = [
            ['kompetensi_id' => $kompetensi[0], 'skor' => 2],
            ['kompetensi_id' => $kompetensi[1], 'skor' => 3],
            ['kompetensi_id' => $kompetensi[2], 'skor' => 2],
        ];
        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/tinjauan/buka')
            ->assertStatus(409)->assertJsonPath('code', 'REVIEW_NOT_READY');

        $this->actingAs($kader)->postJson('/api/pendampingan/'.$p->id.'/asesmen/awal', ['skor' => $skorAwal])
            ->assertCreated()->assertJsonPath('data.jenis', 'awal')->assertJsonPath('data.locked', false);
        $asesmen = Asesmen::firstOrFail();
        $this->actingAs($kader)->postJson('/api/pendampingan/'.$p->id.'/asesmen/awal', ['skor' => $skorAwal])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');
        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/tinjauan/buka')
            ->assertStatus(409)->assertJsonPath('code', 'REVIEW_NOT_READY');
        $this->actingAs($kader)->patchJson('/api/asesmen/'.$asesmen->id, ['komentar' => 'Diperbarui'])
            ->assertOk()->assertJsonPath('data.komentar', 'Diperbarui');
        $this->travel(8)->days();
        $this->actingAs($kader)->patchJson('/api/asesmen/'.$asesmen->id, ['komentar' => 'Terlambat'])
            ->assertStatus(409)->assertJsonPath('code', 'ASSESSMENT_LOCKED');
        $this->travelBack();
        $this->actingAs($lain)->patchJson('/api/asesmen/'.$asesmen->id, ['komentar' => 'Lain'])->assertStatus(403);

        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/rencana/tujuan', [
            'judul' => 'Tujuan pengembangan kader',
            'indikator_keberhasilan' => 'Indikator keberhasilan tujuan',
            'tanggal_target' => now()->addDays(10)->toDateString(),
        ])->assertCreated();
        $this->actingAs($fas)->postJson('/api/rencana/'.$p->rencana->id.'/terbitkan')->assertOk();

        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/rujukan', [
            'mentor_id' => $mentor->id,
            'alasan_kebutuhan' => 'Kebutuhan rujukan sebelum tutup siklus',
            'persetujuan_kader' => true,
        ])->assertCreated();

        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/tinjauan/buka')
            ->assertOk()->assertJsonPath('data.review_opened_at', fn ($v) => $v !== null);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $kader->id, 'jenis' => 'tinjauan_dibuka']);
        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/tinjauan/buka')->assertStatus(409);

        $skorAkhir = [
            ['kompetensi_id' => $kompetensi[0], 'skor' => 4],
            ['kompetensi_id' => $kompetensi[1], 'skor' => 3],
            ['kompetensi_id' => $kompetensi[2], 'skor' => 1],
        ];
        $this->actingAs($kader)->postJson('/api/pendampingan/'.$p->id.'/asesmen/akhir', ['skor' => $skorAkhir])->assertCreated();

        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/tinjauan/tutup', [])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($fas)->postJson('/api/pendampingan/'.$p->id.'/tinjauan/tutup', [
            'komentar_tinjauan' => 'Perkembangan kader baik',
        ])->assertOk()->assertJsonPath('data.status', 'selesai')->assertJsonPath('data.rencana.status', 'selesai');
        $this->assertSame('dibatalkan', RujukanMentor::firstOrFail()->status);

        $detail = $this->actingAs($kader)->getJson('/api/pendampingan/'.$p->id)->assertOk();
        $detail->assertJsonPath('data.asesmen.perbandingan.0.selisih', 2)->assertJsonPath('data.asesmen.perbandingan.0.meningkat', true);
        $this->assertSame('selesai', Pendampingan::find($p->id)->status);

        // Siklus baru untuk minat sama.
        $this->actingAs($kader)->postJson('/api/kader/permintaan-minat', $this->payloadMinat([$minat]))->assertCreated();
        $this->assertSame(2, Pendampingan::where('kader_id', $kader->id)->where('minat_id', $minat->id)->count());

        // Tutup tanpa asesmen akhir memerlukan konfirmasi.
        [$kader2, $fas2, $minat2, $p2] = $this->siapkanPendampingan('Minat Konfirmasi');
        $komp2 = $minat2->kompetensi()->pluck('id')->all();
        $this->actingAs($kader2)->postJson('/api/pendampingan/'.$p2->id.'/asesmen/awal', [
            'skor' => array_map(fn ($id) => ['kompetensi_id' => $id, 'skor' => 2], $komp2),
        ])->assertCreated();
        $this->actingAs($fas2)->postJson('/api/pendampingan/'.$p2->id.'/rencana/tujuan', [
            'judul' => 'Tujuan kedua kader',
            'indikator_keberhasilan' => 'Indikator kedua kader',
            'tanggal_target' => now()->addDays(10)->toDateString(),
        ])->assertCreated();
        $this->actingAs($fas2)->postJson('/api/rencana/'.$p2->rencana->id.'/terbitkan')->assertOk();
        $this->actingAs($fas2)->postJson('/api/pendampingan/'.$p2->id.'/tinjauan/buka')->assertOk();
        $this->actingAs($fas2)->postJson('/api/pendampingan/'.$p2->id.'/tinjauan/tutup', [
            'komentar_tinjauan' => 'Menutup tanpa asesmen akhir',
        ])->assertStatus(409)->assertJsonPath('code', 'KONFIRMASI_DIPERLUKAN')
            ->assertJsonPath('meta.alasan', 'asesmen_akhir_belum_dikirim');
        $this->actingAs($fas2)->postJson('/api/pendampingan/'.$p2->id.'/tinjauan/tutup', [
            'komentar_tinjauan' => 'Menutup tanpa asesmen akhir',
            'konfirmasi_tanpa_asesmen_akhir' => true,
        ])->assertOk()->assertJsonPath('data.status', 'selesai');

        $p3 = $this->aktifkanPendampingan($kader2, $fas2, $minat2);
        $this->actingAs($kader)->postJson('/api/admin/pendampingan/'.$p3->id.'/akhiri', ['alasan' => 'Tidak boleh'])->assertStatus(403);
        $this->actingAs($admin)->postJson('/api/admin/pendampingan/'.$p3->id.'/akhiri', ['alasan' => 'Kader berhenti aktif'])
            ->assertOk()->assertJsonPath('data.status', 'diakhiri');
    }
}
