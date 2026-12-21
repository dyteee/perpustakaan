<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('loans')) {
            Schema::table('loans', function (Blueprint $table) {
                if (!Schema::hasColumn('loans', 'book_copy_code')) {
                    $table->string('book_copy_code', 50)->nullable()->after('book_id')->index();
                }
                if (!Schema::hasColumn('loans', 'copy_number')) {
                    $table->unsignedInteger('copy_number')->default(1)->after('book_copy_code');
                }
            });
        }

        if (Schema::hasTable('peminjaman')) {
            Schema::table('peminjaman', function (Blueprint $table) {
                if (!Schema::hasColumn('peminjaman', 'barcode_buku')) {
                    $table->string('barcode_buku', 50)->nullable()->after('buku_id')->index();
                }
                if (!Schema::hasColumn('peminjaman', 'nomor_eksemplar')) {
                    $table->unsignedInteger('nomor_eksemplar')->default(1)->after('barcode_buku');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('loans')) {
            Schema::table('loans', function (Blueprint $table) {
                if (Schema::hasColumn('loans', 'book_copy_code')) {
                    $table->dropColumn('book_copy_code');
                }
                if (Schema::hasColumn('loans', 'copy_number')) {
                    $table->dropColumn('copy_number');
                }
            });
        }

        if (Schema::hasTable('peminjaman')) {
            Schema::table('peminjaman', function (Blueprint $table) {
                if (Schema::hasColumn('peminjaman', 'barcode_buku')) {
                    $table->dropColumn('barcode_buku');
                }
                if (Schema::hasColumn('peminjaman', 'nomor_eksemplar')) {
                    $table->dropColumn('nomor_eksemplar');
                }
            });
        }
    }
};

