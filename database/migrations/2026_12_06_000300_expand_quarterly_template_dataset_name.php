<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quarterly_templates', function (Blueprint $table) {
            $table->string('nama_data', 100)->change();
        });

        Schema::table('quarterly_submissions', function (Blueprint $table) {
            $table->string('nama_data', 100)->change();
        });
    }

    public function down(): void
    {
        Schema::table('quarterly_templates', function (Blueprint $table) {
            $table->enum('nama_data', ['KELOMPOK_DISULUH', 'MASYARAKAT_DILATIH', 'PESERTA_DIDIK'])->change();
        });

        Schema::table('quarterly_submissions', function (Blueprint $table) {
            $table->enum('nama_data', ['KELOMPOK_DISULUH', 'MASYARAKAT_DILATIH', 'PESERTA_DIDIK'])->change();
        });
    }
};
