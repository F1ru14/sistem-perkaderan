<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facilitator_profiles', function (Blueprint $table) {
            $table->json('rumpun')->nullable()->after('kapasitas');
        });

        DB::table('facilitator_profiles')->update([
            'rumpun' => json_encode(['entrepreneur', 'politisi', 'akademisi', 'pengabdi_persyarikatan']),
        ]);
    }

    public function down(): void
    {
        Schema::table('facilitator_profiles', function (Blueprint $table) {
            $table->dropColumn('rumpun');
        });
    }
};
