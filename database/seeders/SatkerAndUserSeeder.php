<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SatkerAndUserSeeder extends Seeder
{
    public function run(): void
    {
        $satkers = [
            'PUSLUH' => 'Pusat Penyuluhan Kelautan dan Perikanan',
            'PUSLAT' => 'Pusat Pelatihan Kelautan dan Perikanan',
            'PUSDIK' => 'Pusat Pendidikan Kelautan dan Perikanan',
            'PUSSS' => 'Pusat Standarisasi dan Sertifikasi Sumber Daya Manusia Kelautan dan Perikanan',
        ];

        foreach ($satkers as $kode => $nama) {
            DB::table('satkers')->updateOrInsert(
                ['kode' => $kode],
                ['nama' => $nama, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        $password = Hash::make('password');

        User::query()->updateOrCreate(
            ['email' => 'admin@pradata.test'],
            ['name' => 'Administrator PRADATA', 'satker_id' => null, 'role' => 'admin', 'is_active' => true, 'password' => $password],
        );
        User::query()->updateOrCreate(
            ['email' => 'viewer@pradata.test'],
            ['name' => 'Viewer PRADATA', 'satker_id' => null, 'role' => 'viewer', 'is_active' => true, 'password' => $password],
        );

        foreach (array_keys($satkers) as $kode) {
            User::query()->updateOrCreate(
                ['email' => mb_strtolower($kode).'@pradata.test'],
                [
                    'name' => "Operator {$kode}",
                    'satker_id' => DB::table('satkers')->where('kode', $kode)->value('id'),
                    'role' => 'pusat',
                    'is_active' => true,
                    'password' => $password,
                ],
            );
        }
    }
}
