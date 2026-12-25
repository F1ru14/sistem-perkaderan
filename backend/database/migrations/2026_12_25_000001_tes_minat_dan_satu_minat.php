<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplikat = DB::table('kader_minat')
            ->select('kader_id')
            ->groupBy('kader_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('kader_id');
        if ($duplikat->isNotEmpty()) {
            throw new RuntimeException('Konsolidasikan kader_minat menjadi tepat 1 minat per Kader sebelum migrasi (duplikat: '.$duplikat->join(', ').').');
        }

        Schema::create('tes_minat_soal', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedTinyInteger('urutan')->unique();
            $table->text('teks');
            $table->string('status', 20)->default('aktif');
            $table->timestamps();

            $table->index(['status', 'urutan']);
        });
        DB::statement("ALTER TABLE tes_minat_soal ADD CONSTRAINT tes_minat_soal_status_check CHECK (status IN ('aktif','nonaktif'))");

        Schema::create('tes_minat_opsi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('soal_id')->constrained('tes_minat_soal')->restrictOnDelete();
            $table->unsignedTinyInteger('urutan');
            $table->text('teks');
            $table->timestamps();

            $table->unique(['soal_id', 'urutan']);
        });

        Schema::create('tes_minat_opsi_bobot', function (Blueprint $table) {
            $table->foreignUuid('opsi_id')->constrained('tes_minat_opsi')->restrictOnDelete();
            $table->foreignUuid('minat_id')->constrained('minat')->restrictOnDelete();
            $table->unsignedTinyInteger('bobot');

            $table->primary(['opsi_id', 'minat_id']);
        });
        DB::statement('ALTER TABLE tes_minat_opsi_bobot ADD CONSTRAINT tes_minat_opsi_bobot_bobot_check CHECK (bobot BETWEEN 1 AND 5)');

        Schema::create('tes_minat_hasil', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kader_id')->constrained('users')->restrictOnDelete();
            $table->json('jawaban');
            $table->json('skor');
            $table->json('rekomendasi');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['kader_id', 'created_at']);
        });

        Schema::table('kader_minat', function (Blueprint $table) {
            $table->unique('kader_id');
        });
        Schema::table('kader_minat', function (Blueprint $table) {
            $table->dropUnique(['kader_id', 'minat_id']);
        });
    }

    public function down(): void
    {
        Schema::table('kader_minat', function (Blueprint $table) {
            $table->unique(['kader_id', 'minat_id']);
        });
        Schema::table('kader_minat', function (Blueprint $table) {
            $table->dropUnique(['kader_id']);
        });

        Schema::dropIfExists('tes_minat_hasil');
        Schema::dropIfExists('tes_minat_opsi_bobot');
        Schema::dropIfExists('tes_minat_opsi');
        Schema::dropIfExists('tes_minat_soal');
    }
};
