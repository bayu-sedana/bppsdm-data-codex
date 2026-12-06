<?php

namespace Database\Seeders;

use App\Services\MasterWilayahCsvImporter;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(SatkerAndUserSeeder::class);

        $csvPath = base_path('desa.csv');
        if (is_file($csvPath)) {
            $total = app(MasterWilayahCsvImporter::class)->import($csvPath);
            $this->command?->info(number_format($total, 0, ',', '.').' baris master wilayah berhasil diimpor.');
        } else {
            $this->command?->warn('desa.csv tidak ditemukan; master wilayah belum diimpor.');
        }
    }
}
