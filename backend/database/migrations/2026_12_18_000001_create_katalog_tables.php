<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kader_profiles', function (Blueprint $table) {
            $table->uuid('user_id')->primary();
            $table->string('nim', 30)->unique();
            $table->text('whatsapp');
            $table->smallInteger('angkatan');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::create('facilitator_profiles', function (Blueprint $table) {
            $table->uuid('user_id')->primary();
            $table->smallInteger('kapasitas')->default(10);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
        DB::statement('ALTER TABLE facilitator_profiles ADD CONSTRAINT facilitator_kapasitas_check CHECK (kapasitas BETWEEN 1 AND 999)');

        Schema::create('mentor_profiles', function (Blueprint $table) {
            $table->uuid('user_id')->primary();
            $table->string('jabatan_organisasi', 150)->nullable();
            $table->string('biografi', 300)->nullable();
            $table->text('contact_email')->nullable();
            $table->text('contact_whatsapp')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::create('minat', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama', 100)->unique();
            $table->text('deskripsi');
            $table->string('rumpun', 30);
            $table->string('status', 20)->default('nonaktif');
            $table->timestamps();

            $table->index(['rumpun', 'status']);
        });
        DB::statement("ALTER TABLE minat ADD CONSTRAINT minat_rumpun_check CHECK (rumpun IN ('entrepreneur','politisi','akademisi','pengabdi_persyarikatan'))");
        DB::statement("ALTER TABLE minat ADD CONSTRAINT minat_status_check CHECK (status IN ('aktif','nonaktif'))");

        Schema::create('kompetensi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('minat_id')->constrained('minat')->restrictOnDelete();
            $table->string('nama', 120);
            $table->tinyInteger('urutan')->default(1);
            $table->timestamps();

            $table->unique(['minat_id', 'nama']);
        });

        Schema::create('facilitator_minat', function (Blueprint $table) {
            $table->foreignUuid('fasilitator_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('minat_id')->constrained('minat')->restrictOnDelete();
            $table->primary(['fasilitator_id', 'minat_id']);
        });

        Schema::create('mentor_minat', function (Blueprint $table) {
            $table->foreignUuid('mentor_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('minat_id')->constrained('minat')->restrictOnDelete();
            $table->primary(['mentor_id', 'minat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mentor_minat');
        Schema::dropIfExists('facilitator_minat');
        Schema::dropIfExists('kompetensi');
        Schema::dropIfExists('minat');
        Schema::dropIfExists('mentor_profiles');
        Schema::dropIfExists('facilitator_profiles');
        Schema::dropIfExists('kader_profiles');
    }
};
