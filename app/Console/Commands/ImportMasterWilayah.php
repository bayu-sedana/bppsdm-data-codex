<?php

namespace App\Console\Commands;

use App\Services\MasterWilayahCsvImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportMasterWilayah extends Command
{
    protected $signature = 'wilayah:import {path=desa.csv : Lokasi file desa.csv}';

    protected $description = 'Mengganti master wilayah dari file desa.csv secara transaksional';

    public function handle(MasterWilayahCsvImporter $importer): int
    {
        $path = (string) $this->argument('path');
        $resolvedPath = preg_match('/^(?:[A-Za-z]:[\\\\\/]|\/)/', $path) === 1 ? $path : base_path($path);

        $this->components->info("Mengimpor master wilayah dari {$resolvedPath}");

        try {
            $total = $importer->import($resolvedPath);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(number_format($total, 0, ',', '.').' baris wilayah berhasil diimpor.');

        return self::SUCCESS;
    }
}
