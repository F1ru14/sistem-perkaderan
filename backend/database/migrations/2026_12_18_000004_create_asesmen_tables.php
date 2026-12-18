<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asesmen', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pendampingan_id')->constrained('pendampingan')->restrictOnDelete();
            $table->string('jenis', 10);
            $table->text('komentar')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();

            $table->unique(['pendampingan_id', 'jenis']);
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
        Schema::dropIfExists('asesmen_skor');
        Schema::dropIfExists('asesmen');
    }
};
