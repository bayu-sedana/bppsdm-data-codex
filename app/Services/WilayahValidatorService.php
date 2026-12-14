<?php

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

class WilayahValidatorService
{
    private const LABELS = [
        'provinsi' => 'Provinsi',
        'kab_kota' => 'Kabupaten/Kota',
        'kecamatan' => 'Kecamatan',
        'desa' => 'Desa/Kelurahan',
    ];

    /**
     * @return array{provinsi: string, kab_kota: string, kecamatan: string, desa: string}
     */
    public function validate(string $provinsi, string $kabKota, string $kecamatan, string $desa): array
    {
        /** @var array{provinsi: string, kab_kota: string, kecamatan: string, desa: string} $validated */
        $validated = $this->validateAvailable([
            'provinsi' => $provinsi,
            'kab_kota' => $kabKota,
            'kecamatan' => $kecamatan,
            'desa' => $desa,
        ]);

        return $validated;
    }

    /**
     * Validates the hierarchy represented by the supplied columns. Monthly sheets
     * may stop at province, regency/city, or district level.
     *
     * @param  array{provinsi?: string, kab_kota?: string, kecamatan?: string, desa?: string}  $values
     * @return array<string, string>
     */
    public function validateAvailable(array $values): array
    {
        $normalized = [];

        foreach (array_keys(self::LABELS) as $level) {
            if (array_key_exists($level, $values)) {
                $normalized[$level] = $this->normalize($values[$level]);
            }
        }

        if ($normalized === []) {
            return [];
        }

        $query = DB::table('master_wilayahs');

        foreach ($normalized as $level => $value) {
            $query->where($level, $value);

            if (! (clone $query)->exists()) {
                throw new DomainException(self::LABELS[$level]." '{$value}' tidak sesuai dengan hierarki master wilayah.");
            }
        }

        return $normalized;
    }

    /**
     * Memeriksa hierarki wilayah tanpa menghentikan pemeriksaan pada level
     * pertama yang gagal, sehingga seluruh kesalahan satu baris dapat
     * dilaporkan sekaligus.
     *
     * @param  array{provinsi?: string, kab_kota?: string, kecamatan?: string, desa?: string}  $values
     * @return array{normalized: array<string, string>, errors: list<string>, matched: array<string, string>}
     */
    public function analyze(array $values): array
    {
        $normalized = [];

        foreach (array_keys(self::LABELS) as $level) {
            if (array_key_exists($level, $values)) {
                $normalized[$level] = $this->normalize($values[$level]);
            }
        }

        if ($normalized === []) {
            return ['normalized' => [], 'errors' => [], 'matched' => []];
        }

        $query = DB::table('master_wilayahs');
        $errors = [];
        $matched = [];

        foreach ($normalized as $level => $value) {
            $query->where($level, $value);

            if (! (clone $query)->exists()) {
                $errors[] = self::LABELS[$level]." '{$value}' tidak sesuai dengan hierarki master wilayah";
            } elseif ($errors === []) {
                $matched[$level] = $value;
            }
        }

        return ['normalized' => $normalized, 'errors' => $errors, 'matched' => $matched];
    }

    /**
     * @param  iterable<list<string>>  $sheetLevels
     * @return array<string, array<string, string>>
     */
    public function monthlyLookup(iterable $sheetLevels): array
    {
        $paths = [];
        foreach ($sheetLevels as $levels) {
            $path = [];
            foreach (array_keys(array_intersect_key(self::LABELS, array_fill_keys($levels, true))) as $level) {
                $path[] = $level;
                $paths[implode(',', $path)] = $path;
            }
        }

        if ($paths === []) {
            return [];
        }

        $lookup = [];
        $rows = DB::table('master_wilayahs')->select(array_keys(self::LABELS))->orderBy('id')->cursor();
        foreach ($rows as $row) {
            $values = (array) $row;
            $keys = array_map($this->comparisonKey(...), $values);

            foreach ($paths as $signature => $levels) {
                $path = array_map(fn (string $level): string => $keys[$level], $levels);
                $lookup[$signature][serialize($path)] ??= $values[$levels[array_key_last($levels)]];
            }
        }

        return $lookup;
    }

    /**
     * @param  array<string, string>  $values
     * @param  array<string, array<string, string>>  $lookup
     * @return array{matched: array<string, string>, errors: list<string>}
     */
    public function analyzeMonthly(array $values, array $lookup): array
    {
        $levels = [];
        $path = [];
        $matched = [];
        $errors = [];

        foreach (array_intersect_key(self::LABELS, $values) as $level => $label) {
            $value = $values[$level];
            if ($value === '') {
                break;
            }

            $levels[] = $level;
            $path[] = $this->comparisonKey($value);
            $canonical = $lookup[implode(',', $levels)][serialize($path)] ?? null;

            if ($canonical === null) {
                $errors[] = "{$label} '{$value}' tidak sesuai dengan hierarki master wilayah";
            } else {
                $matched[$level] = $canonical;
            }
        }

        return ['matched' => $matched, 'errors' => $errors];
    }

    public function comparisonKey(string $value): string
    {
        return mb_convert_case(trim($value), MB_CASE_FOLD_SIMPLE, 'UTF-8');
    }

    public function normalize(?string $value): string
    {
        return mb_strtoupper(trim((string) $value), 'UTF-8');
    }
}
