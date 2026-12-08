<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD_NAME = 'Pusat Standardisasi Sistem dan Strategi';

    private const NEW_NAME = 'Pusat Standarisasi dan Sertifikasi Sumber Daya Manusia Kelautan dan Perikanan';

    public function up(): void
    {
        DB::table('satkers')
            ->where('kode', 'PUSSS')
            ->where('nama', self::OLD_NAME)
            ->update([
                'nama' => self::NEW_NAME,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('satkers')
            ->where('kode', 'PUSSS')
            ->where('nama', self::NEW_NAME)
            ->update([
                'nama' => self::OLD_NAME,
                'updated_at' => now(),
            ]);
    }
};