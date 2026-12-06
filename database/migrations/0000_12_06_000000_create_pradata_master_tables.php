<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satkers', function (Blueprint $table) {
            $table->id();
            $table->enum('kode', ['PUSLUH', 'PUSLAT', 'PUSDIK', 'PUSSS'])->unique();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('api_clients', function (Blueprint $table) {
            $table->id();
            $table->string('client_name');
            $table->string('username')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('master_wilayahs', function (Blueprint $table) {
            $table->id();
            $table->string('provinsi', 100);
            $table->string('kab_kota', 120);
            $table->string('kecamatan', 120);
            $table->string('desa', 150);
            $table->timestamps();

            $table->index('provinsi');
            $table->index(['provinsi', 'kab_kota']);
            $table->index(['provinsi', 'kab_kota', 'kecamatan']);
            $table->unique(['provinsi', 'kab_kota', 'kecamatan', 'desa'], 'master_wilayah_hierarchy_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_wilayahs');
        Schema::dropIfExists('api_clients');
        Schema::dropIfExists('satkers');
    }
};
