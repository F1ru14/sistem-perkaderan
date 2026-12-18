<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rujukan_mentor', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pendampingan_id')->constrained('pendampingan')->restrictOnDelete();
            $table->foreignUuid('mentor_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('tujuan_id')->nullable()->constrained('tujuan_pengembangan')->restrictOnDelete();
            $table->text('alasan_kebutuhan');
            $table->text('catatan_untuk_mentor')->nullable();
            $table->timestamp('persetujuan_kader_at');
            $table->string('status', 20)->default('menunggu');
            $table->string('alasan_penolakan', 500)->nullable();
            $table->text('catatan_pendampingan')->nullable();
            $table->text('catatan_hasil')->nullable();
            $table->string('alasan_pembatalan', 500)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['pendampingan_id', 'status']);
            $table->index(['mentor_id', 'status']);
            $table->index(['status', 'created_at']);
        });
        DB::statement("ALTER TABLE rujukan_mentor ADD CONSTRAINT rujukan_status_check CHECK (status IN ('menunggu','diterima','ditolak','dibatalkan','selesai'))");
        DB::statement("ALTER TABLE rujukan_mentor ADD COLUMN active_key VARCHAR(80) GENERATED ALWAYS AS (CASE WHEN status IN ('menunggu','diterima') THEN CONCAT(pendampingan_id, ':', mentor_id) ELSE NULL END) STORED, ADD UNIQUE KEY rujukan_active_key_unique (active_key)");

        Schema::create('rujukan_riwayat', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rujukan_id')->constrained('rujukan_mentor')->restrictOnDelete();
            $table->string('status_asal', 20)->nullable();
            $table->string('status_tujuan', 20);
            $table->uuid('aktor_id')->nullable();
            $table->string('catatan', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['rujukan_id', 'created_at']);
        });

        Schema::create('refleksi_rujukan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rujukan_id')->unique()->constrained('rujukan_mentor')->restrictOnDelete();
            $table->foreignUuid('kader_id')->constrained('users')->restrictOnDelete();
            $table->text('isi');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refleksi_rujukan');
        Schema::dropIfExists('rujukan_riwayat');
        Schema::dropIfExists('rujukan_mentor');
    }
};
