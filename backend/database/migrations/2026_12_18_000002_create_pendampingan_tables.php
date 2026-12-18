<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendampingan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kader_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('fasilitator_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignUuid('minat_id')->constrained('minat')->restrictOnDelete();
            $table->string('status', 20)->default('belum_terhubung');
            $table->text('motivasi');
            $table->text('tujuan_awal');
            $table->string('alasan_penolakan', 500)->nullable();
            $table->string('alasan_pembatalan', 500)->nullable();
            $table->string('alasan_pengakhiran', 500)->nullable();
            $table->uuid('dibatalkan_oleh')->nullable();
            $table->timestamp('active_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->uuid('closed_by')->nullable();
            $table->timestamp('review_opened_at')->nullable();
            $table->string('review_comment', 500)->nullable();
            $table->timestamp('review_closed_at')->nullable();
            $table->timestamps();

            $table->index(['kader_id', 'status']);
            $table->index(['fasilitator_id', 'status']);
            $table->index(['minat_id', 'status']);
            $table->index(['status', 'active_at']);
            $table->index(['status', 'review_opened_at']);
        });
        DB::statement("ALTER TABLE pendampingan ADD CONSTRAINT pendampingan_status_check CHECK (status IN ('menunggu','belum_terhubung','ditolak','aktif','dibatalkan','selesai','diakhiri'))");
        DB::statement("ALTER TABLE pendampingan ADD COLUMN open_key VARCHAR(80) GENERATED ALWAYS AS (CASE WHEN status IN ('menunggu','belum_terhubung','aktif') THEN CONCAT(kader_id, ':', minat_id) ELSE NULL END) STORED, ADD UNIQUE KEY pendampingan_open_key_unique (open_key)");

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

        Schema::create('rencana_pengembangan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pendampingan_id')->unique()->constrained('pendampingan')->restrictOnDelete();
            $table->string('status', 20)->default('draf');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE rencana_pengembangan ADD CONSTRAINT rencana_status_check CHECK (status IN ('draf','aktif','selesai'))");

        Schema::create('tujuan_pengembangan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rencana_id')->constrained('rencana_pengembangan')->restrictOnDelete();
            $table->string('judul', 120);
            $table->string('indikator_keberhasilan', 300);
            $table->date('tanggal_target');
            $table->string('status', 20)->default('terbuka');
            $table->timestamps();

            $table->index(['rencana_id', 'created_at']);
        });
        DB::statement("ALTER TABLE tujuan_pengembangan ADD CONSTRAINT tujuan_status_check CHECK (status IN ('terbuka','tercapai','tidak_tercapai'))");

        Schema::create('tujuan_riwayat', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tujuan_id')->constrained('tujuan_pengembangan')->restrictOnDelete();
            $table->string('jenis', 20);
            $table->string('nilai_lama', 300)->nullable();
            $table->string('nilai_baru', 300);
            $table->string('alasan', 500)->nullable();
            $table->uuid('aktor_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tujuan_id', 'created_at']);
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
    }

    public function down(): void
    {
        Schema::dropIfExists('refleksi_sesi');
        Schema::dropIfExists('catatan_sesi');
        Schema::dropIfExists('tujuan_riwayat');
        Schema::dropIfExists('tujuan_pengembangan');
        Schema::dropIfExists('rencana_pengembangan');
        Schema::dropIfExists('pendampingan_riwayat');
        Schema::dropIfExists('pendampingan');
    }
};
