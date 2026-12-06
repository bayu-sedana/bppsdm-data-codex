<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use SplFileObject;

class MasterWilayahCsvImporter
{
    private const REQUIRED_HEADERS = ['nama_desa', 'nama_kecamatan', 'nama_kab_kota', 'nama_provinsi'];

    public function import(string $path, int $batchSize = 1000): int
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("File CSV tidak dapat dibaca: {$path}");
        }

        $csv = new SplFileObject($path, 'r');
        $csv->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);
        $headers = $csv->fgetcsv();

        if ($headers === false || $headers === [null]) {
            throw new RuntimeException('File CSV tidak memiliki header.');
        }

        $headers = array_map(
            fn ($header) => trim(mb_strtolower(ltrim((string) $header, "\xEF\xBB\xBF"))),
            $headers,
        );
        $indexes = array_flip($headers);

        foreach (self::REQUIRED_HEADERS as $header) {
            if (! array_key_exists($header, $indexes)) {
                throw new RuntimeException("Kolom wajib '{$header}' tidak ditemukan pada CSV.");
            }
        }

        return DB::transaction(function () use ($csv, $indexes, $batchSize): int {
            DB::table('master_wilayahs')->delete();
            $batch = [];
            $total = 0;
            $now = now();

            while (! $csv->eof()) {
                $row = $csv->fgetcsv();
                if ($row === false || $row === [null]) {
                    continue;
                }

                $values = [
                    'provinsi' => $this->normalize($row[$indexes['nama_provinsi']] ?? null),
                    'kab_kota' => $this->normalize($row[$indexes['nama_kab_kota']] ?? null),
                    'kecamatan' => $this->normalize($row[$indexes['nama_kecamatan']] ?? null),
                    'desa' => $this->normalize($row[$indexes['nama_desa']] ?? null),
                ];

                if (in_array('', $values, true)) {
                    throw new RuntimeException('Data wilayah kosong ditemukan pada baris '.($csv->key() + 1).'.');
                }

                $batch[] = [...$values, 'created_at' => $now, 'updated_at' => $now];

                if (count($batch) >= $batchSize) {
                    $total += DB::table('master_wilayahs')->insertOrIgnore($batch);
                    $batch = [];
                }
            }

            if ($batch !== []) {
                $total += DB::table('master_wilayahs')->insertOrIgnore($batch);
            }

            return $total;
        }, 3);
    }

    private function normalize(mixed $value): string
    {
        return mb_strtoupper(trim((string) $value), 'UTF-8');
    }
}
