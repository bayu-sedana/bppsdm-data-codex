<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel penampung baris impor menyimpan seluruh baris yang diperiksa, bukan
 * hanya yang gagal, agar berkas kerja dapat memuat data lengkap. Baris yang
 * lolos ditandai dengan gagal_import bernilai null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('quarterly_import_failures', 'quarterly_import_rows');

        Schema::table('quarterly_import_rows', function (Blueprint $table) {
            $table->text('gagal_import')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('quarterly_import_rows', function (Blueprint $table) {
            $table->text('gagal_import')->nullable(false)->change();
        });

        Schema::rename('quarterly_import_rows', 'quarterly_import_failures');
    }
};
