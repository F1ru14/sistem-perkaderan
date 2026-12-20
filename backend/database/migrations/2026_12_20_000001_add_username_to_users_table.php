<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('name');
        });

        $terpakai = [];
        foreach (DB::table('users')->orderBy('created_at')->get(['id', 'email', 'name']) as $user) {
            $dasar = $user->email ? explode('@', (string) $user->email)[0] : (string) $user->name;
            $dasar = substr(preg_replace('/[^a-z0-9._-]/', '', strtolower(trim($dasar))) ?: 'user', 0, 24);
            $username = $dasar;
            $urut = 1;
            while (isset($terpakai[$username])) {
                $username = $dasar.$urut;
                $urut++;
            }
            $terpakai[$username] = true;
            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable(false)->change();
            $table->string('email', 254)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
            $table->string('email', 254)->nullable(false)->change();
        });
    }
};
