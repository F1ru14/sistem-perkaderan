<?php

namespace Tests\Feature;

use App\Models\CatatanAudit;
use App\Models\CatatanPertemuanMentor;
use App\Models\CatatanSesi;
use App\Models\KaderProfile;
use App\Models\Minat;
use App\Models\Notifikasi;
use App\Models\PenugasanKader;
use App\Models\RujukanMentor;
use App\Models\Semester;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiAdminTest extends TestCase
{
    public function test_admin_katalog_minat_dan_aktivasi(): void
    {
        $admin = $this->buatAdmin();

        $res = $this->actingAs($admin)->postJson('/api/admin/minat', [
            'nama' => 'Minat Baru',
            'deskripsi' => 'Deskripsi minat baru yang lengkap.',
            'rumpun' => 'politisi',
            'status' => 'nonaktif',
            'kompetensi' => [
                ['nama' => 'Kompetensi A', 'urutan' => 1],
                ['nama' => 'Kompetensi B', 'urutan' => 2],
                ['nama' => 'Kompetensi C', 'urutan' => 3],
            ],
        ]);
        $res->assertCreated()->assertJsonPath('data.status', 'nonaktif')->assertJsonCount(3, 'data.kompetensi');
        $minat = Minat::where('nama', 'Minat Baru')->firstOrFail();

        $this->actingAs($admin)->postJson('/api/admin/minat', [
            'nama' => 'Minat Langsung Aktif',
            'deskripsi' => 'Deskripsi minat langsung aktif.',
            'rumpun' => 'akademisi',
            'status' => 'aktif',
            'kompetensi' => [
                ['nama' => 'K1'], ['nama' => 'K2'], ['nama' => 'K3'],
            ],
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        $this->actingAs($admin)->patchJson('/api/admin/minat/'.$minat->id, ['status' => 'aktif'])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $mentor = $this->buatMentor('Mentor Katalog', [$minat->id]);
        $this->actingAs($admin)->patchJson('/api/admin/minat/'.$minat->id, ['status' => 'aktif'])
            ->assertOk()->assertJsonPath('data.status', 'aktif')->assertJsonPath('data.mentor_aktif_count', 1);

        $resPol = $this->actingAs($admin)->postJson('/api/admin/minat', [
            'nama' => 'Minat Politisi Lain',
            'deskripsi' => 'Minat lain dalam rumpun yang sama.',
            'rumpun' => 'politisi',
            'status' => 'nonaktif',
            'kompetensi' => [
                ['nama' => 'Kompetensi A'], ['nama' => 'Kompetensi B'], ['nama' => 'Kompetensi C'],
            ],
        ])->assertCreated();
        $this->actingAs($admin)->patchJson('/api/admin/minat/'.$resPol->json('data.id'), ['status' => 'aktif'])
            ->assertOk()->assertJsonPath('data.status', 'aktif');
        $this->actingAs($admin)->postJson('/api/admin/minat', [
            'nama' => 'Minat Langsung Aktif Juga',
            'deskripsi' => 'Minat aktif karena rumpun sudah punya Mentor.',
            'rumpun' => 'politisi',
            'status' => 'aktif',
            'kompetensi' => [
                ['nama' => 'Kompetensi A'], ['nama' => 'Kompetensi B'], ['nama' => 'Kompetensi C'],
            ],
        ])->assertCreated()->assertJsonPath('data.status', 'aktif');

        $this->actingAs($admin)->getJson('/api/admin/minat')->assertOk()
            ->assertJsonFragment(['nama' => 'Minat Baru']);

        $kader = $this->buatKader();
        $km = $this->buatKaderMinat($kader, $minat);
        $fas = $this->buatFasilitator('Fas', 5);
        $p = $this->buatPendampingan($kader, $fas, 'aktif');
        $this->buatSiklus($p, $km);
        $this->actingAs($admin)->patchJson('/api/admin/minat/'.$minat->id, [
            'kompetensi' => [
                ['nama' => 'Kompetensi A'], ['nama' => 'Kompetensi B'], ['nama' => 'Kompetensi D'],
            ],
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertDatabaseMissing('kompetensi', ['minat_id' => $minat->id, 'nama' => 'Kompetensi D']);
    }

    public function test_admin_pengguna_buat_reset_status_dan_penghalang(): void
    {
        $admin = $this->buatAdmin('Admin Utama', 'utama@admin.test');

        $res = $this->actingAs($admin)->postJson('/api/admin/pengguna', [
            'name' => 'Fasilitator Baru',
            'username' => 'fasbaru',
            'email' => 'FasBaru@Example.com',
            'role' => 'fasilitator',
        ]);
        $res->assertCreated()->assertJsonPath('data.user.email', 'fasbaru@example.com')
            ->assertJsonPath('data.user.must_change_password', true);
        $sandi = $res->json('data.password_sementara');
        $this->assertIsString($sandi);
        $user = User::where('email', 'fasbaru@example.com')->firstOrFail();
        $this->assertTrue(Hash::check($sandi, $user->password));
        $audit = CatatanAudit::where('aksi', 'buat_akun')->where('entitas_id', $user->id)->firstOrFail();
        $this->assertStringNotContainsString($sandi, json_encode($audit->data_sesudah));

        $this->actingAs($admin)->postJson('/api/admin/pengguna/'.$user->id.'/reset-sandi')
            ->assertOk()->assertJsonStructure(['data' => ['user', 'password_sementara']]);
        $this->assertTrue($user->fresh()->must_change_password);

        $this->actingAs($admin)->getJson('/api/admin/pengguna?role=fasilitator&q=FasBaru')->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->actingAs($admin)->patchJson('/api/admin/pengguna/'.$admin->id, ['role' => 'mentor'])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');
        $this->actingAs($admin)->postJson('/api/admin/pengguna/'.$admin->id.'/status', ['status' => 'nonaktif'])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');
        $this->assertSame('admin', $admin->fresh()->role);

        $kader = $this->buatKader();
        $minat = $this->buatMinat('Minat Penghalang');
        $fas = $this->buatFasilitator('Fas Penghalang', 5);
        $this->buatKaderMinat($kader, $minat);
        $this->buatPendampingan($kader, $fas, 'aktif');
        $this->actingAs($admin)->postJson('/api/admin/pengguna/'.$fas->id.'/status', ['status' => 'nonaktif'])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');
        $this->actingAs($admin)->postJson('/api/admin/pengguna/'.$kader->id.'/status', ['status' => 'nonaktif'])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');

        // Mentor dengan rujukan menunggu tidak dapat dinonaktifkan.
        $mentor = $this->buatMentor('Mentor Penghalang', [$minat->id]);
        $kader2 = $this->buatKader('Kader Dua');
        $km2 = $this->buatKaderMinat($kader2, $minat);
        $fas2 = $this->buatFasilitator('Fas Dua', 5);
        $p2 = $this->buatPendampingan($kader2, $fas2, 'aktif');
        $s2 = $this->buatSiklus($p2, $km2);
        RujukanMentor::create([
            'siklus_minat_id' => $s2->id,
            'mentor_id' => $mentor->id,
            'dibuat_oleh' => $fas2->id,
            'alasan_kebutuhan' => 'Alasan kebutuhan mentor',
            'persetujuan_kader_at' => now(),
            'status' => 'menunggu',
        ]);
        $this->actingAs($admin)->postJson('/api/admin/pengguna/'.$mentor->id.'/status', ['status' => 'nonaktif'])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');
    }

    public function test_admin_akun_dorman_dan_keputusan(): void
    {
        $admin = $this->buatAdmin();
        $dorman = $this->buatKader('Dorman');
        $dorman->forceFill(['last_login_at' => now()->subMonths(7)])->save();
        $aktif = $this->buatKader('Aktif');
        $aktif->forceFill(['last_login_at' => now()->subDay()])->save();

        $this->actingAs($admin)->getJson('/api/admin/akun-dorman')->assertOk()
            ->assertJsonFragment(['email' => $dorman->email])
            ->assertJsonMissing(['email' => $aktif->email]);

        $this->actingAs($admin)->postJson('/api/admin/akun-dorman/'.$aktif->id.'/keputusan', ['keputusan' => 'nonaktifkan'])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');

        $this->actingAs($admin)->postJson('/api/admin/akun-dorman/'.$dorman->id.'/keputusan', [
            'keputusan' => 'nonaktifkan',
            'catatan' => 'Tidak aktif 6 bulan',
        ])->assertOk()->assertJsonPath('data.status', 'nonaktif');
        $this->assertDatabaseHas('catatan_audit', ['aksi' => 'keputusan_dorman', 'entitas_id' => $dorman->id]);

        $this->actingAs($admin)->postJson('/api/admin/akun-dorman/'.$dorman->id.'/keputusan', [
            'keputusan' => 'aktifkan_kembali',
        ])->assertOk()->assertJsonPath('data.status', 'aktif');
    }

    public function test_admin_fasilitator_dan_mentor_update(): void
    {
        $admin = $this->buatAdmin();
        $m1 = $this->buatMinat('Minat F1');
        $m2 = $this->buatMinat('Minat F2');
        $fas = $this->buatFasilitator('Fas Beban', 5);
        foreach (range(1, 3) as $i) {
            $kader = $this->buatKader('K'.$i);
            $this->buatKaderMinat($kader, $m1);
            $this->buatPendampingan($kader, $fas, 'aktif');
        }
        $this->actingAs($admin)->patchJson('/api/admin/fasilitator/'.$fas->id, ['kapasitas' => 2])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($admin)->patchJson('/api/admin/fasilitator/'.$fas->id, ['kapasitas' => 6])
            ->assertOk()->assertJsonPath('data.profil.kapasitas', 6)
            ->assertJsonPath('data.profil.beban_aktif', 3);

        $m3 = $this->buatMinat('Minat F3', 'politisi');
        $mentor = $this->buatMentor('Mentor Tunggal', [$m1->id]);
        $this->actingAs($admin)->patchJson('/api/admin/mentor/'.$mentor->id, [
            'minat_keahlian' => [$m2->id],
            'contact_email' => 'mentor@test.id',
        ])->assertOk()->assertJsonPath('data.profil.minat_keahlian.0.id', $m2->id);
        $this->actingAs($admin)->patchJson('/api/admin/mentor/'.$mentor->id, [
            'minat_keahlian' => [$m3->id],
            'contact_email' => 'mentor@test.id',
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($admin)->patchJson('/api/admin/mentor/'.$mentor->id, [
            'minat_keahlian' => [$m1->id],
            'contact_email' => 'mentor.baru@test.id',
            'contact_whatsapp' => '081234567890',
            'jabatan_organisasi' => 'Pakar',
            'biografi' => 'Biografi singkat',
        ])->assertOk()->assertJsonPath('data.profil.contact_whatsapp', '6281234567890');
        $this->assertSame('mentor.baru@test.id', $mentor->mentorProfile->fresh()->contact_email);
        $audit = CatatanAudit::where('aksi', 'atur_mentor')->where('entitas_id', $mentor->id)->firstOrFail();
        $this->assertStringNotContainsString('6281234567890', json_encode($audit->data_sesudah));
    }

    public function test_penjagaan_cakupan_rumpun_mentor_dan_ringkasan_dasbor(): void
    {
        $admin = $this->buatAdmin();
        $mEnt1 = $this->buatMinat('Minat Ent 1', 'entrepreneur');
        $mEnt2 = $this->buatMinat('Minat Ent 2', 'entrepreneur');
        $mPol = $this->buatMinat('Minat Pol 1', 'politisi');
        $mentorA = $this->buatMentor('Mentor A', [$mEnt1->id]);

        $this->actingAs($admin)->postJson('/api/admin/pengguna/'.$mentorA->id.'/status', ['status' => 'nonaktif'])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');
        $this->actingAs($admin)->patchJson('/api/admin/mentor/'.$mentorA->id, [
            'minat_keahlian' => [$mPol->id],
            'contact_email' => 'mentor.a@test.id',
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        // Setelah ada Mentor B di Entrepreneur, A boleh pindah ke Politisi.
        $mentorB = $this->buatMentor('Mentor B', [$mEnt2->id]);
        $this->actingAs($admin)->patchJson('/api/admin/mentor/'.$mentorA->id, [
            'minat_keahlian' => [$mPol->id],
            'contact_email' => 'mentor.a@test.id',
        ])->assertOk()->assertJsonPath('data.profil.rumpun', ['politisi']);
        $this->actingAs($admin)->patchJson('/api/admin/mentor/'.$mentorB->id, [
            'minat_keahlian' => [$mEnt2->id],
            'contact_email' => 'mentor.b@test.id',
        ])->assertOk();

        // A satu-satunya Mentor aktif Politisi, B satu-satunya Mentor aktif Entrepreneur.
        $this->actingAs($admin)->postJson('/api/admin/pengguna/'.$mentorA->id.'/status', ['status' => 'nonaktif'])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');
        $this->actingAs($admin)->postJson('/api/admin/pengguna/'.$mentorB->id.'/status', ['status' => 'nonaktif'])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');

        $this->actingAs($admin)->patchJson('/api/admin/minat/'.$mPol->id, ['rumpun' => 'akademisi'])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        $ringkasan = collect($this->actingAs($admin)->getJson('/api/admin/dasbor')->assertOk()
            ->json('data.operasional.mentor_per_rumpun'))->pluck('jumlah', 'rumpun')->all();
        $this->assertSame([
            'entrepreneur' => 1,
            'politisi' => 1,
            'akademisi' => 0,
            'pengabdi_persyarikatan' => 0,
        ], $ringkasan);
    }

    public function test_admin_semester_dan_ekspor_csv(): void
    {
        $admin = $this->buatAdmin();
        $this->actingAs($admin)->postJson('/api/admin/semester', [
            'nama' => 'Semester Salah', 'tanggal_mulai' => '2026-12-31', 'tanggal_selesai' => '2026-01-01',
        ])->assertStatus(422);
        $this->actingAs($admin)->postJson('/api/admin/semester', [
            'nama' => 'Semester A', 'tanggal_mulai' => '2026-01-01', 'tanggal_selesai' => '2026-06-30',
        ])->assertCreated();
        $a = Semester::where('nama', 'Semester A')->firstOrFail();
        $this->actingAs($admin)->postJson('/api/admin/semester/'.$a->id.'/aktifkan')->assertOk()->assertJsonPath('data.aktif', true);
        $this->actingAs($admin)->postJson('/api/admin/semester', [
            'nama' => 'Semester B', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-12-31',
        ])->assertCreated();
        $b = Semester::where('nama', 'Semester B')->firstOrFail();
        $this->actingAs($admin)->postJson('/api/admin/semester/'.$b->id.'/aktifkan')->assertOk();
        $this->assertFalse($a->fresh()->aktif);
        $this->assertTrue($b->fresh()->aktif);
        $this->actingAs($admin)->getJson('/api/admin/semester')->assertOk()->assertJsonCount(2, 'data');

        $semester = $b;
        $kader = $this->buatKader('Kader Ekspor', 'kader.ekspor@test.id', 'NIMEXPORT');
        $minat = $this->buatMinat('Minat Ekspor');
        $km = $this->buatKaderMinat($kader, $minat);
        $fas = $this->buatFasilitator('Fas Ekspor', 5);
        $mentor = $this->buatMentor('Mentor Ekspor', [$minat->id], 'mentor.ekspor@test.id', '628777666555');
        $p = $this->buatPendampingan($kader, $fas, 'aktif');
        $siklus = $this->buatSiklus($p, $km);
        PenugasanKader::create([
            'pendampingan_id' => $p->id,
            'slot' => 1,
            'judul' => 'Penugasan Ekspor',
            'instruksi' => 'Instruksi penugasan ekspor.',
            'hasil_diharapkan' => 'Hasil penugasan ekspor.',
            'tenggat' => now()->addDays(3)->toDateString(),
            'status' => 'diberikan',
            'dibuat_oleh' => $fas->id,
        ]);
        $r = RujukanMentor::create([
            'siklus_minat_id' => $siklus->id,
            'mentor_id' => $mentor->id,
            'dibuat_oleh' => $fas->id,
            'alasan_kebutuhan' => 'Kebutuhan ekspor',
            'persetujuan_kader_at' => now(),
            'status' => 'selesai',
            'catatan_hasil' => 'Hasil bimbingan',
        ]);
        CatatanPertemuanMentor::create([
            'rujukan_id' => $r->id,
            'tanggal_pertemuan' => now()->toDateString(),
            'catatan' => 'Catatan pertemuan ekspor.',
        ]);
        CatatanSesi::create([
            'pendampingan_id' => $p->id,
            'fasilitator_id' => $fas->id,
            'tanggal_sesi' => now()->toDateString(),
            'moda' => 'luring',
            'topik' => 'Sesi ekspor',
            'catatan_pembahasan' => 'Catatan pembahasan sesi ekspor.',
        ]);

        $this->actingAs($kader)->getJson('/api/admin/ekspor/akun')->assertStatus(403);
        $this->actingAs($fas)->getJson('/api/admin/ekspor/akun')->assertStatus(403);

        $res = $this->actingAs($admin)->get('/api/admin/ekspor/akun?semester_id='.$semester->id);
        $res->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $csvAkun = $res->streamedContent();
        $this->assertStringContainsString('nama,username,email,peran,status', $csvAkun);
        $this->assertStringContainsString('Kader Ekspor', $csvAkun);
        $this->assertStringNotContainsString('$2y$', $csvAkun);
        $this->assertStringNotContainsString('mentor.ekspor@test.id', $csvAkun);

        $csvR = $this->actingAs($admin)->get('/api/admin/ekspor/rujukan?semester_id='.$semester->id)->assertOk()->streamedContent();
        $this->assertStringContainsString('mentor.ekspor@test.id', $csvR);
        $this->assertStringContainsString('Hasil bimbingan', $csvR);

        $csvP = $this->actingAs($admin)->get('/api/admin/ekspor/penugasan?semester_id='.$semester->id)->assertOk()->streamedContent();
        $this->assertStringContainsString('Penugasan Ekspor', $csvP);
        $csvM = $this->actingAs($admin)->get('/api/admin/ekspor/pertemuan?semester_id='.$semester->id)->assertOk()->streamedContent();
        $this->assertStringContainsString('Catatan pertemuan ekspor.', $csvM);

        $this->assertSame(4, CatatanAudit::where('aksi', 'ekspor')->count());

        $kosong = $this->actingAs($admin)->get('/api/admin/ekspor/sesi?minat_id='.$this->buatMinat('Minat Kosong')->id);
        $kosong->assertOk();
        $this->assertSame(1, count(array_filter(explode("\n", trim($kosong->streamedContent())))));

        $this->actingAs($admin)->getJson('/api/admin/ekspor/rujukan?rumpun=politisi&minat_id='.$minat->id)
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($admin)->getJson('/api/admin/ekspor/tidak-ada')->assertStatus(404)->assertJsonPath('code', 'NOT_FOUND');
    }

    public function test_dasbor_admin_ringkasan_dan_metrik(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 03:00:00', 'UTC'));
        $admin = $this->buatAdmin();
        $kader = $this->buatKader();
        $fas = $this->buatFasilitator('Fas', 5);

        $this->actingAs($admin)->getJson('/api/admin/dasbor')->assertOk()->assertJsonPath('data.semester_aktif', null);

        $semester = $this->buatSemester('Semester Desember', true, '2026-12-01', '2026-12-31');
        $minat = $this->buatMinat('Minat Dasbor', 'akademisi', ['K1', 'K2', 'K3']);
        $mentor = $this->buatMentor('Mentor Dasbor', [$minat->id], 'mentor.dasbor@test.id', '628111222333');
        $km = $this->buatKaderMinat($kader, $minat);
        KaderProfile::where('user_id', $kader->id)->update(['siap_rujukan' => true]);
        $p = $this->buatPendampingan($kader, $fas, 'aktif', [
            'active_at' => Carbon::parse('2026-12-09 03:00:00', 'UTC'),
            'created_at' => Carbon::parse('2026-12-08 03:00:00', 'UTC'),
        ]);
        $p->forceFill(['created_at' => Carbon::parse('2026-12-08 03:00:00', 'UTC')])->save();
        $siklus = $this->buatSiklus($p, $km, 'selesai', [
            'active_at' => Carbon::parse('2026-12-09 03:00:00', 'UTC'),
            'review_opened_at' => Carbon::parse('2026-12-15 03:00:00', 'UTC'),
            'review_closed_at' => Carbon::parse('2026-12-17 03:00:00', 'UTC'),
            'review_comment' => 'Komentar tinjauan',
            'closed_at' => Carbon::parse('2026-12-17 03:00:00', 'UTC'),
        ]);
        $siklus->forceFill(['created_at' => Carbon::parse('2026-12-09 03:00:00', 'UTC')])->save();
        foreach ([1, 2, 3] as $slot) {
            $t = PenugasanKader::create([
                'pendampingan_id' => $p->id,
                'slot' => $slot,
                'judul' => 'Tugas '.$slot,
                'instruksi' => 'Instruksi tugas yang cukup panjang.',
                'hasil_diharapkan' => 'Hasil tugas '.$slot,
                'tenggat' => Carbon::parse('2026-12-25 03:00:00', 'UTC')->toDateString(),
                'status' => 'diterima',
                'dibuat_oleh' => $fas->id,
            ]);
            $t->forceFill(['created_at' => Carbon::parse('2026-12-'.(9 + $slot).' 03:00:00', 'UTC')])->save();
        }
        $komp = $minat->kompetensi()->pluck('id')->all();
        $this->buatAsesmen($siklus, 'awal', [$komp[0] => 2, $komp[1] => 3, $komp[2] => 2]);
        $this->buatAsesmen($siklus, 'akhir', [$komp[0] => 4, $komp[1] => 3, $komp[2] => 1]);
        foreach (['2026-12-15', '2026-12-16'] as $tgl) {
            CatatanSesi::create([
                'pendampingan_id' => $p->id, 'fasilitator_id' => $fas->id, 'tanggal_sesi' => $tgl,
                'moda' => 'luring', 'topik' => 'Sesi '.$tgl, 'catatan_pembahasan' => 'Catatan pembahasan '.$tgl,
            ]);
        }
        $r = RujukanMentor::create([
            'siklus_minat_id' => $siklus->id, 'mentor_id' => $mentor->id, 'dibuat_oleh' => $fas->id,
            'alasan_kebutuhan' => 'Kebutuhan dasbor', 'persetujuan_kader_at' => now(), 'status' => 'selesai',
            'responded_at' => Carbon::parse('2026-12-15 03:00:00', 'UTC'),
            'completed_at' => Carbon::parse('2026-12-16 03:00:00', 'UTC'),
            'catatan_hasil' => 'Hasil bimbingan',
        ]);
        $r->forceFill(['created_at' => Carbon::parse('2026-12-14 03:00:00', 'UTC')])->save();

        $res = $this->actingAs($admin)->getJson('/api/admin/dasbor?semester_id='.$semester->id.'&bulan=2026-12');
        $res->assertOk()
            ->assertJsonPath('data.semester_aktif.id', $semester->id)
            ->assertJsonPath('data.indikator.0.kode', 'BO-001')
            ->assertJsonPath('data.indikator.0.teks', '100,0%')
            ->assertJsonPath('data.indikator.1.teks', '100,0%')
            ->assertJsonPath('data.indikator.2.teks', '100,0%')
            ->assertJsonPath('data.indikator.3.teks', '100,0%')
            ->assertJsonPath('data.operasional.kader_terdaftar', 1)
            ->assertJsonPath('data.operasional.kader_aktif', 1);
        $this->assertStringNotContainsString('mentor.dasbor@test.id', $res->getContent());
        $this->assertStringNotContainsString('628111222333', $res->getContent());

        $ring = $this->actingAs($admin)->getJson('/api/admin/ringkasan-bulanan?semester_id='.$semester->id);
        $ring->assertOk()->assertJsonStructure(['data' => ['indikator', 'sumber']]);
        $this->assertDatabaseHas('peristiwa_analitik', ['nama' => 'dasbor_dibuka']);

        $this->actingAs($kader)->getJson('/api/admin/dasbor')->assertStatus(403);
        $this->actingAs($fas)->getJson('/api/admin/dasbor')->assertStatus(403);
        $kaderDasbor = $this->actingAs($kader)->getJson('/api/dasbor')->assertOk()
            ->assertJsonPath('data.peran', 'kader')
            ->assertJsonPath('data.pendampingan.0.siap_rujukan', true);
        $this->assertStringNotContainsString('mentor.dasbor@test.id', $kaderDasbor->getContent());
        $this->assertStringNotContainsString('628111222333', $kaderDasbor->getContent());
        $this->actingAs($fas)->getJson('/api/dasbor')->assertOk()->assertJsonPath('data.peran', 'fasilitator');
    }

    public function test_notifikasi_pemeliharaan_dan_health(): void
    {
        $this->get('/up')->assertOk();

        $admin = $this->buatAdmin();
        $kader = $this->buatKader();
        $minat = $this->buatMinat('Minat Ambang');
        $fas = $this->buatFasilitator('Fas', 5);
        $mentor = $this->buatMentor('Mentor', [$minat->id]);

        $km = $this->buatKaderMinat($kader, $minat);
        $p = $this->buatPendampingan($kader, $fas, 'menunggu');
        $p->forceFill(['created_at' => now()->subDays(4)])->save();

        $kader2 = $this->buatKader('Kader 2');
        $km2 = $this->buatKaderMinat($kader2, $minat);
        $pb = $this->buatPendampingan($kader2, null, 'belum_terhubung');
        $pb->forceFill(['created_at' => now()->subDays(8)])->save();

        $kader3 = $this->buatKader('Kader 3');
        $km3 = $this->buatKaderMinat($kader3, $minat);
        $pa = $this->buatPendampingan($kader3, $fas, 'aktif', ['active_at' => now()->subDays(31)]);
        $pa->forceFill(['created_at' => now()->subDays(35)])->save();
        $sa = $this->buatSiklus($pa, $km3, 'aktif', ['active_at' => now()->subDays(31)]);
        PenugasanKader::create([
            'pendampingan_id' => $pa->id,
            'slot' => 1,
            'judul' => 'Tugas lewat tenggat',
            'instruksi' => 'Instruksi tugas yang cukup panjang.',
            'hasil_diharapkan' => 'Hasil tugas pertama.',
            'tenggat' => now()->subDay()->toDateString(),
            'status' => 'diberikan',
            'dibuat_oleh' => $fas->id,
        ]);
        $r = RujukanMentor::create([
            'siklus_minat_id' => $sa->id, 'mentor_id' => $mentor->id, 'dibuat_oleh' => $fas->id,
            'alasan_kebutuhan' => 'Alasan kebutuhan rujukan', 'persetujuan_kader_at' => now(), 'status' => 'menunggu',
        ]);
        $r->forceFill(['created_at' => now()->subWeekdays(8)])->save();
        $dorman = $this->buatKader('Dorman');
        $dorman->forceFill(['last_login_at' => now()->subMonths(7)])->save();

        $this->artisan('pemeliharaan:harian')->assertSuccessful();
        $jumlah = Notifikasi::where('user_id', $admin->id)->count();
        $this->assertGreaterThanOrEqual(7, $jumlah);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $admin->id, 'jenis' => 'ambang_permintaan_menunggu']);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $admin->id, 'jenis' => 'ambang_penugasan_lewat_tenggat']);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $admin->id, 'jenis' => 'ambang_dorman', 'entitas_id' => $dorman->id]);
        $this->assertSame('aktif', $dorman->fresh()->status);
        $this->artisan('pemeliharaan:harian')->assertSuccessful();
        $this->assertSame($jumlah, Notifikasi::where('user_id', $admin->id)->count());

        $notif = Notifikasi::where('user_id', $kader->id)->first();
        if (! $notif) {
            $notif = Notifikasi::create([
                'user_id' => $kader->id, 'jenis' => 'uji', 'judul' => 'Judul', 'pesan' => 'Pesan',
                'entitas_jenis' => 'pendampingan', 'entitas_id' => $p->id, 'kunci_deduplikasi' => 'uji-1',
            ]);
        }
        $this->actingAs($kader)->getJson('/api/notifikasi/ringkasan')->assertOk()->assertJsonPath('data.belum_dibaca', 1);
        $this->actingAs($kader2)->postJson('/api/notifikasi/'.$notif->id.'/baca')->assertStatus(403);
        $this->actingAs($kader)->postJson('/api/notifikasi/'.$notif->id.'/baca')->assertOk()->assertJsonPath('data.belum_dibaca', 0);
        $this->actingAs($kader)->postJson('/api/notifikasi/'.$notif->id.'/baca')->assertOk();
        $this->actingAs($kader)->postJson('/api/notifikasi/baca-semua')->assertOk()->assertJsonPath('data.belum_dibaca', 0);
        $this->actingAs($kader)->getJson('/api/notifikasi')->assertOk()->assertJsonStructure(['data', 'meta']);
    }

    public function test_admin_cakupan_rumpun_fasilitator_dan_penghalang(): void
    {
        $admin = $this->buatAdmin();
        $penuh = $this->buatFasilitator('Fas Penuh', 10);
        $a = $this->buatFasilitator('Fas A', 5, ['entrepreneur']);

        $this->actingAs($admin)->patchJson('/api/admin/fasilitator/'.$a->id, [
            'kapasitas' => 6,
            'rumpun' => ['entrepreneur'],
        ])->assertOk()
            ->assertJsonPath('data.profil.kapasitas', 6)
            ->assertJsonPath('data.profil.rumpun', ['entrepreneur']);
        $audit = CatatanAudit::where('aksi', 'atur_fasilitator')->where('entitas_id', $a->id)->firstOrFail();
        $this->assertSame(['entrepreneur'], $audit->data_sesudah['rumpun']);

        $this->actingAs($admin)->patchJson('/api/admin/fasilitator/'.$penuh->id, [
            'kapasitas' => 10,
            'rumpun' => ['politisi', 'akademisi', 'pengabdi_persyarikatan'],
        ])->assertOk();

        $this->actingAs($admin)->patchJson('/api/admin/fasilitator/'.$a->id, [
            'kapasitas' => 6,
            'rumpun' => ['politisi'],
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($admin)->postJson('/api/admin/pengguna/'.$a->id.'/status', ['status' => 'nonaktif'])
            ->assertStatus(409)->assertJsonPath('code', 'STATE_CONFLICT');
        $this->assertSame('aktif', $a->fresh()->status);

        $this->actingAs($admin)->patchJson('/api/admin/fasilitator/'.$a->id, [
            'kapasitas' => 6,
            'rumpun' => ['ngawur'],
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->actingAs($admin)->patchJson('/api/admin/fasilitator/'.$a->id, [
            'kapasitas' => 6,
            'rumpun' => [],
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        $this->actingAs($admin)->patchJson('/api/admin/fasilitator/'.$penuh->id, [
            'kapasitas' => 10,
            'rumpun' => array_keys(Minat::RUMPUN),
        ])->assertOk();
        $this->actingAs($admin)->patchJson('/api/admin/fasilitator/'.$a->id, [
            'kapasitas' => 6,
            'rumpun' => ['politisi'],
        ])->assertOk()->assertJsonPath('data.profil.rumpun', ['politisi']);
        $this->actingAs($admin)->postJson('/api/admin/pengguna/'.$a->id.'/status', ['status' => 'nonaktif'])
            ->assertOk()->assertJsonPath('data.status', 'nonaktif');

        $this->actingAs($admin)->postJson('/api/admin/pengguna', [
            'name' => 'Fas Baru',
            'username' => 'fasbaru2',
            'email' => 'fasbaru2@example.com',
            'role' => 'fasilitator',
            'rumpun' => ['akademisi'],
        ])->assertCreated()->assertJsonPath('data.user.profil.rumpun', ['akademisi']);
        $this->actingAs($admin)->postJson('/api/admin/pengguna', [
            'name' => 'Fas Tidak Valid',
            'username' => 'fasbaru3',
            'email' => 'fasbaru3@example.com',
            'role' => 'fasilitator',
            'rumpun' => ['ngawur'],
        ])->assertStatus(422);
    }

    public function test_pelepasan_cakupan_ditolak_saat_pendampingan_atau_rujukan_aktif(): void
    {
        $admin = $this->buatAdmin();
        $mEnt = $this->buatMinat('Minat Ent Aktif', 'entrepreneur');
        $mPol = $this->buatMinat('Minat Pol Aktif', 'politisi');

        $penuh = $this->buatFasilitator('Fas Penuh Aktif', 10);
        $fas = $this->buatFasilitator('Fas Aktif', 5, ['entrepreneur', 'politisi']);
        $kader = $this->buatKader('Kader Dipandu');
        $this->buatKaderMinat($kader, $mPol);
        $this->buatPendampingan($kader, $fas, 'aktif');

        $this->actingAs($admin)->patchJson('/api/admin/fasilitator/'.$fas->id, [
            'kapasitas' => 5,
            'rumpun' => ['entrepreneur'],
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame(['entrepreneur', 'politisi'], $fas->facilitatorProfile->fresh()->rumpun);

        $this->actingAs($admin)->patchJson('/api/admin/fasilitator/'.$fas->id, [
            'kapasitas' => 5,
            'rumpun' => ['politisi'],
        ])->assertOk()->assertJsonPath('data.profil.rumpun', ['politisi']);

        $this->buatMentor('Mentor Penuh Aktif', [$mEnt->id, $mPol->id]);
        $mentor = $this->buatMentor('Mentor Aktif', [$mEnt->id, $mPol->id]);
        $kader2 = $this->buatKader('Kader Rujukan');
        $this->buatKaderMinat($kader2, $mPol);
        $p2 = $this->buatPendampingan($kader2, $penuh, 'aktif');
        $siklus = $this->buatSiklus($p2, $kader2->kaderMinat()->firstOrFail());
        $rujukan = RujukanMentor::create([
            'siklus_minat_id' => $siklus->id,
            'mentor_id' => $mentor->id,
            'dibuat_oleh' => $penuh->id,
            'alasan_kebutuhan' => 'Butuh arahan pada rumpun aktif',
            'persetujuan_kader_at' => now(),
            'status' => 'menunggu',
        ]);

        $this->actingAs($admin)->patchJson('/api/admin/mentor/'.$mentor->id, [
            'minat_keahlian' => [$mEnt->id],
            'contact_email' => 'mentor.aktif@test.id',
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertDatabaseHas('mentor_minat', ['mentor_id' => $mentor->id, 'minat_id' => $mPol->id]);

        $rujukan->update(['status' => 'selesai']);
        $this->actingAs($admin)->patchJson('/api/admin/mentor/'.$mentor->id, [
            'minat_keahlian' => [$mEnt->id],
            'contact_email' => 'mentor.aktif@test.id',
        ])->assertOk()->assertJsonPath('data.profil.rumpun', ['entrepreneur']);
    }

    public function test_minat_aktif_dapat_pindah_rumpun_jika_mentornya_menjadi_penutup_rumpun_baru(): void
    {
        $admin = $this->buatAdmin();
        $mPindah = $this->buatMinat('Minat Pindah Rumpun', 'politisi');
        $mPolLain = $this->buatMinat('Minat Politisi Penutup', 'politisi');
        $mTanpaMentor = $this->buatMinat('Minat Tanpa Mentor', 'politisi');
        $this->buatMentor('Mentor Pemilik Minat', [$mPindah->id]);
        $this->buatMentor('Mentor Politisi Penutup', [$mPolLain->id]);

        $this->actingAs($admin)->patchJson('/api/admin/minat/'.$mTanpaMentor->id, [
            'rumpun' => 'akademisi',
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');

        $this->actingAs($admin)->patchJson('/api/admin/minat/'.$mPindah->id, [
            'rumpun' => 'akademisi',
        ])->assertOk()->assertJsonPath('data.rumpun', 'akademisi');
        $this->assertSame('akademisi', $mPindah->fresh()->rumpun);
    }

    public function test_pindah_rumpun_minat_ditolak_jika_pendampingan_atau_rujukan_aktif_tidak_mencakup_rumpun_baru(): void
    {
        $admin = $this->buatAdmin();
        $mPindah = $this->buatMinat('Minat Dipindah dengan Kader', 'politisi');
        $mPolLain = $this->buatMinat('Minat Politisi Pendamping', 'politisi');
        $mAka = $this->buatMinat('Minat Akademisi Tujuan', 'akademisi');
        $mRujukan = $this->buatMinat('Minat Dipindah dengan Rujukan', 'politisi');

        $mentorPol = $this->buatMentor('Mentor Politisi Penutup', [$mPolLain->id]);
        $this->buatMentor('Mentor Akademisi Tujuan', [$mAka->id]);
        $fasPenuh = $this->buatFasilitator('Fas Penuh Pindah', 10);
        $fas = $this->buatFasilitator('Fas Politisi Saja', 5, ['politisi']);

        $kader = $this->buatKader('Kader Terdampak Pindah');
        $this->buatKaderMinat($kader, $mPindah);
        $this->buatPendampingan($kader, $fas, 'aktif');

        $this->actingAs($admin)->patchJson('/api/admin/minat/'.$mPindah->id, [
            'rumpun' => 'akademisi',
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame('politisi', $mPindah->fresh()->rumpun);

        $this->actingAs($admin)->patchJson('/api/admin/fasilitator/'.$fas->id, [
            'kapasitas' => 5,
            'rumpun' => ['politisi', 'akademisi'],
        ])->assertOk();
        $this->actingAs($admin)->patchJson('/api/admin/minat/'.$mPindah->id, [
            'rumpun' => 'akademisi',
        ])->assertOk()->assertJsonPath('data.rumpun', 'akademisi');

        $kader2 = $this->buatKader('Kader Rujukan Terdampak');
        $this->buatKaderMinat($kader2, $mRujukan);
        $p2 = $this->buatPendampingan($kader2, $fasPenuh, 'aktif');
        $siklus = $this->buatSiklus($p2, $kader2->kaderMinat()->firstOrFail());
        $rujukan = RujukanMentor::create([
            'siklus_minat_id' => $siklus->id,
            'mentor_id' => $mentorPol->id,
            'dibuat_oleh' => $fasPenuh->id,
            'alasan_kebutuhan' => 'Rujukan aktif sebelum pindah rumpun minat',
            'persetujuan_kader_at' => now(),
            'status' => 'menunggu',
        ]);

        $this->actingAs($admin)->patchJson('/api/admin/minat/'.$mRujukan->id, [
            'rumpun' => 'akademisi',
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertSame('politisi', $mRujukan->fresh()->rumpun);

        $rujukan->update(['status' => 'dibatalkan']);
        $this->actingAs($admin)->patchJson('/api/admin/minat/'.$mRujukan->id, [
            'rumpun' => 'akademisi',
        ])->assertOk()->assertJsonPath('data.rumpun', 'akademisi');
    }
}
