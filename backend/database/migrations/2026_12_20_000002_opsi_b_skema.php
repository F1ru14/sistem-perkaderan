<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Data operasional lama belum dipakai di produksi (TSD v0.7); reset aman lewat seed ulang.
        Schema::disableForeignKeyConstraints();
        foreach ([
            'refleksi_rujukan', 'rujukan_riwayat', 'catatan_pertemuan_mentor', 'rujukan_mentor',
            'asesmen_skor', 'asesmen', 'refleksi_sesi', 'catatan_sesi',
            'tujuan_riwayat', 'tujuan_pengembangan', 'rencana_pengembangan',
            'pendampingan_riwayat', 'pendampingan', 'kader_minat', 'siklus_minat',
            'penugasan_kader', 'penugasan_riwayat', 'facilitator_minat',
        ] as $tabel) {
            Schema::dropIfExists($tabel);
        }
        Schema::enableForeignKeyConstraints();

        if (! Schema::hasColumn('kader_profiles', 'siap_rujukan')) {
            Schema::table('kader_profiles', function (Blueprint $table) {
                $table->boolean('siap_rujukan')->default(false)->after('angkatan');
            });
        }

        Schema::create('kader_minat', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kader_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('minat_id')->constrained('minat')->restrictOnDelete();
            $table->text('motivasi');
            $table->json('tujuan_awal');
            $table->timestamps();

            $table->unique(['kader_id', 'minat_id']);
        });

        Schema::create('pendampingan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kader_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('fasilitator_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('belum_terhubung');
            $table->string('alasan_penolakan', 500)->nullable();
            $table->string('alasan_pembatalan', 500)->nullable();
            $table->string('alasan_pengakhiran', 500)->nullable();
            $table->uuid('dibatalkan_oleh')->nullable();
            $table->timestamp('active_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->uuid('closed_by')->nullable();
            $table->timestamps();

            $table->index(['kader_id', 'status']);
            $table->index(['fasilitator_id', 'status']);
            $table->index(['status', 'active_at']);
        });
        DB::statement("ALTER TABLE pendampingan ADD CONSTRAINT pendampingan_status_check CHECK (status IN ('menunggu','belum_terhubung','ditolak','aktif','dibatalkan','diakhiri'))");
        DB::statement("ALTER TABLE pendampingan ADD COLUMN open_key VARCHAR(36) GENERATED ALWAYS AS (CASE WHEN status IN ('menunggu','belum_terhubung','aktif') THEN kader_id ELSE NULL END) STORED, ADD UNIQUE KEY pendampingan_open_key_unique (open_key)");

        Schema::create('pendampingan_riwayat', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pendampingan_id')->constrained('pendampingan')->restrictOnDelete();
            $table->string('jenis', 20);
            $table->string('status_asal', 20)->nullable();
            $table->string('status_tujuan', 20)->nullable();
            $table->uuid('fasilitator_asal')->nullable();
            $table->uuid('fasilitator_tujuan')->nullable();
            $table->uuid('aktor_id')->nullable();
            $table->string('alasan', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['pendampingan_id', 'created_at']);
        });

        Schema::create('siklus_minat', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pendampingan_id')->constrained('pendampingan')->restrictOnDelete();
            $table->foreignUuid('kader_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('kader_minat_id')->constrained('kader_minat')->restrictOnDelete();
            $table->foreignUuid('minat_id')->constrained('minat')->restrictOnDelete();
            $table->string('status', 20)->default('aktif');
            $table->timestamp('active_at')->nullable();
            $table->timestamp('review_opened_at')->nullable();
            $table->string('review_comment', 500)->nullable();
            $table->timestamp('review_closed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->uuid('closed_by')->nullable();
            $table->timestamps();

            $table->index(['pendampingan_id', 'status']);
            $table->index(['kader_id', 'minat_id', 'status']);
            $table->index(['status', 'active_at']);
            $table->index(['status', 'review_opened_at']);
        });
        DB::statement("ALTER TABLE siklus_minat ADD CONSTRAINT siklus_minat_status_check CHECK (status IN ('aktif','selesai','diakhiri'))");
        DB::statement("ALTER TABLE siklus_minat ADD COLUMN active_key VARCHAR(80) GENERATED ALWAYS AS (CASE WHEN status = 'aktif' THEN CONCAT(kader_id, ':', minat_id) ELSE NULL END) STORED, ADD UNIQUE KEY siklus_minat_active_key_unique (active_key)");

        Schema::create('penugasan_kader', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pendampingan_id')->constrained('pendampingan')->restrictOnDelete();
            $table->unsignedTinyInteger('slot');
            $table->string('judul', 120);
            $table->text('instruksi');
            $table->string('hasil_diharapkan', 300);
            $table->date('tenggat');
            $table->string('status', 20)->default('diberikan');
            $table->text('catatan_kader')->nullable();
            $table->string('tautan_bukti', 500)->nullable();
            $table->timestamp('dikumpulkan_pada')->nullable();
            $table->text('umpan_balik')->nullable();
            $table->timestamp('ditinjau_pada')->nullable();
            $table->uuid('ditinjau_oleh')->nullable();
            $table->foreignUuid('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['pendampingan_id', 'slot']);
            $table->index(['pendampingan_id', 'status']);
        });
        DB::statement('ALTER TABLE penugasan_kader ADD CONSTRAINT penugasan_slot_check CHECK (slot BETWEEN 1 AND 3)');
        DB::statement("ALTER TABLE penugasan_kader ADD CONSTRAINT penugasan_status_check CHECK (status IN ('diberikan','dikumpulkan','revisi','diterima'))");

        Schema::create('penugasan_riwayat', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('penugasan_id')->constrained('penugasan_kader')->restrictOnDelete();
            $table->string('jenis', 20);
            $table->text('nilai_lama')->nullable();
            $table->text('nilai_baru')->nullable();
            $table->uuid('aktor_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['penugasan_id', 'created_at']);
        });

        Schema::create('catatan_sesi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pendampingan_id')->constrained('pendampingan')->restrictOnDelete();
            $table->foreignUuid('fasilitator_id')->constrained('users')->restrictOnDelete();
            $table->date('tanggal_sesi');
            $table->string('moda', 10);
            $table->string('topik', 150);
            $table->text('catatan_pembahasan');
            $table->text('tindak_lanjut')->nullable();
            $table->date('tanggal_sesi_berikutnya')->nullable();
            $table->timestamp('disunting_pada')->nullable();
            $table->timestamps();

            $table->index(['pendampingan_id', 'tanggal_sesi']);
            $table->index(['fasilitator_id', 'tanggal_sesi']);
        });
        DB::statement("ALTER TABLE catatan_sesi ADD CONSTRAINT catatan_sesi_moda_check CHECK (moda IN ('luring','daring'))");

        Schema::create('refleksi_sesi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('catatan_sesi_id')->unique()->constrained('catatan_sesi')->restrictOnDelete();
            $table->foreignUuid('kader_id')->constrained('users')->restrictOnDelete();
            $table->text('isi');
            $table->timestamps();
        });

        Schema::create('rujukan_mentor', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('siklus_minat_id')->constrained('siklus_minat')->restrictOnDelete();
            $table->foreignUuid('mentor_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->text('alasan_kebutuhan');
            $table->text('catatan_untuk_mentor')->nullable();
            $table->timestamp('persetujuan_kader_at');
            $table->string('status', 20)->default('menunggu');
            $table->string('alasan_penolakan', 500)->nullable();
            $table->text('catatan_hasil')->nullable();
            $table->string('alasan_pembatalan', 500)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['siklus_minat_id', 'status']);
            $table->index(['mentor_id', 'status']);
            $table->index(['status', 'created_at']);
        });
        DB::statement("ALTER TABLE rujukan_mentor ADD CONSTRAINT rujukan_status_check CHECK (status IN ('menunggu','diterima','ditolak','dibatalkan','selesai'))");
        DB::statement("ALTER TABLE rujukan_mentor ADD COLUMN active_key VARCHAR(80) GENERATED ALWAYS AS (CASE WHEN status IN ('menunggu','diterima') THEN CONCAT(siklus_minat_id, ':', mentor_id) ELSE NULL END) STORED, ADD UNIQUE KEY rujukan_active_key_unique (active_key)");

        Schema::create('catatan_pertemuan_mentor', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rujukan_id')->constrained('rujukan_mentor')->restrictOnDelete();
            $table->date('tanggal_pertemuan');
            $table->text('catatan');
            $table->date('tanggal_pertemuan_berikutnya')->nullable();
            $table->timestamp('disunting_pada')->nullable();
            $table->timestamps();

            $table->index(['rujukan_id', 'tanggal_pertemuan']);
        });

        Schema::create('rujukan_riwayat', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rujukan_id')->constrained('rujukan_mentor')->restrictOnDelete();
            $table->string('jenis', 20)->default('status');
            $table->string('status_asal', 20)->nullable();
            $table->string('status_tujuan', 20)->nullable();
            $table->uuid('aktor_id')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['rujukan_id', 'created_at']);
        });

        Schema::create('refleksi_rujukan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rujukan_id')->unique()->constrained('rujukan_mentor')->restrictOnDelete();
            $table->foreignUuid('kader_id')->constrained('users')->restrictOnDelete();
            $table->text('isi');
            $table->json('rencana_aksi');
            $table->timestamps();
        });

        Schema::create('asesmen', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('siklus_minat_id')->constrained('siklus_minat')->restrictOnDelete();
            $table->string('jenis', 10);
            $table->text('komentar')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();

            $table->unique(['siklus_minat_id', 'jenis']);
        });
        DB::statement("ALTER TABLE asesmen ADD CONSTRAINT asesmen_jenis_check CHECK (jenis IN ('awal','akhir'))");

        Schema::create('asesmen_skor', function (Blueprint $table) {
            $table->foreignUuid('asesmen_id')->constrained('asesmen')->restrictOnDelete();
            $table->foreignUuid('kompetensi_id')->constrained('kompetensi')->restrictOnDelete();
            $table->tinyInteger('skor');
            $table->primary(['asesmen_id', 'kompetensi_id']);
        });
        DB::statement('ALTER TABLE asesmen_skor ADD CONSTRAINT asesmen_skor_skor_check CHECK (skor BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'refleksi_rujukan', 'rujukan_riwayat', 'catatan_pertemuan_mentor', 'rujukan_mentor',
            'asesmen_skor', 'asesmen', 'refleksi_sesi', 'catatan_sesi',
            'penugasan_riwayat', 'penugasan_kader', 'siklus_minat', 'kader_minat',
            'pendampingan_riwayat', 'pendampingan',
        ] as $tabel) {
            Schema::dropIfExists($tabel);
        }
        Schema::enableForeignKeyConstraints();

        if (Schema::hasColumn('kader_profiles', 'siap_rujukan')) {
            Schema::table('kader_profiles', function (Blueprint $table) {
                $table->dropColumn('siap_rujukan');
            });
        }
    }
};
