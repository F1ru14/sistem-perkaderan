<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->string('jenis', 50);
            $table->string('judul', 120);
            $table->string('pesan', 300);
            $table->string('entitas_jenis', 50);
            $table->uuid('entitas_id');
            $table->string('kunci_deduplikasi', 150);
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'kunci_deduplikasi']);
            $table->index(['user_id', 'dibaca_pada', 'created_at']);
        });

        Schema::create('semester', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama', 50)->unique();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('aktif')->default(false);
            $table->timestamps();
        });
        DB::statement('ALTER TABLE semester ADD CONSTRAINT semester_tanggal_check CHECK (tanggal_mulai <= tanggal_selesai)');
        DB::statement('ALTER TABLE semester ADD COLUMN active_key TINYINT GENERATED ALWAYS AS (CASE WHEN aktif = 1 THEN 1 ELSE NULL END) STORED, ADD UNIQUE KEY semester_active_key_unique (active_key)');

        Schema::create('catatan_audit', function (Blueprint $table) {
            $table->id();
            $table->uuid('aktor_id')->nullable();
            $table->string('aksi', 100);
            $table->string('entitas_jenis', 50);
            $table->uuid('entitas_id')->nullable();
            $table->json('data_sebelum')->nullable();
            $table->json('data_sesudah')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entitas_jenis', 'entitas_id']);
            $table->index(['aktor_id', 'created_at']);
        });

        Schema::create('peristiwa_analitik', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50);
            $table->uuid('aktor_id')->nullable();
            $table->json('properti');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['nama', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peristiwa_analitik');
        Schema::dropIfExists('catatan_audit');
        Schema::dropIfExists('semester');
        Schema::dropIfExists('notifikasi');
    }
};
