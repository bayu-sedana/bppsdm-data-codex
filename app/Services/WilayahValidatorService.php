<?php

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

class WilayahValidatorService
{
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

        foreach (['provinsi', 'kab_kota', 'kecamatan', 'desa'] as $level) {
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
                $labels = [
                    'provinsi' => 'Provinsi',
                    'kab_kota' => 'Kabupaten/Kota',
                    'kecamatan' => 'Kecamatan',
                    'desa' => 'Desa/Kelurahan',
                ];

                throw new DomainException("{$labels[$level]} '{$value}' tidak sesuai dengan hierarki master wilayah.");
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
     * @return array{normalized: array<string, string>, errors: array<int, string>}
     */
    public function analyze(array $values): array
    {
        $normalized = [];

        foreach (['provinsi', 'kab_kota', 'kecamatan', 'desa'] as $level) {
            if (array_key_exists($level, $values)) {
                $normalized[$level] = $this->normalize($values[$level]);
            }
        }

        if ($normalized === []) {
            return ['normalized' => [], 'errors' => [], 'matched' => []];
        }

        $labels = [
            'provinsi' => 'Provinsi',
            'kab_kota' => 'Kabupaten/Kota',
            'kecamatan' => 'Kecamatan',
            'desa' => 'Desa/Kelurahan',
        ];

        $query = DB::table('master_wilayahs');
        $errors = [];
        $matched = [];

        foreach ($normalized as $level => $value) {
            $query->where($level, $value);

            if (! (clone $query)->exists()) {
                $errors[] = "{$labels[$level]} '{$value}' tidak sesuai dengan hierarki master wilayah";
            } elseif ($errors === []) {
                $matched[$level] = $value;
            }
        }

        return ['normalized' => $normalized, 'errors' => $errors, 'matched' => $matched];
    }

    public function normalize(?string $value): string
    {
        return mb_strtoupper(trim((string) $value), 'UTF-8');
    }
}
