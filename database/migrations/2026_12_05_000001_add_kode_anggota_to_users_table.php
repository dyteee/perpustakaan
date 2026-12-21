<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'kode_anggota')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('kode_anggota', 25)->nullable()->unique()->after('id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'kode_anggota')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['kode_anggota']);
                $table->dropColumn('kode_anggota');
            });
        }
    }
};
