<?php

namespace App\Support;

/**
 * Tata letak berkas Excel triwulanan, dipakai bersama oleh importer dan
 * pembuat berkas kerja agar keduanya tidak pernah berbeda.
 */
class QuarterlyImportLayout
{
    /**
     * @var array<string, array{table: string, nik: string, number_row: int, data_start: int}>
     */
    public const DATASETS = [
        'KELOMPOK_DISULUH' => [
            'table' => 'quarterly_kelompok_disuluh',
            'nik' => 'nik_ketua_kelompok',
            'number_row' => 6,
            'data_start' => 7,
        ],
        'MASYARAKAT_DILATIH' => [
            'table' => 'quarterly_masyarakat_dilatih',
            'nik' => 'nik',
            'number_row' => 5,
            'data_start' => 6,
        ],
        'PESERTA_DIDIK' => [
            'table' => 'quarterly_peserta_didik',
            'nik' => 'nik_kepala_keluarga',
            'number_row' => 5,
            'data_start' => 7,
        ],
    ];

    /** Kolom tambahan pada berkas kerja, di luar kolom data baku. */
    public const GAGAL_COLUMN = 'gagal_import';

    /** @return array{table: string, nik: string, number_row: int, data_start: int} */
    public static function dataset(string $namaData): array
    {
        return self::DATASETS[$namaData]
            ?? throw new \DomainException("Dataset {$namaData} belum didukung untuk impor.");
    }

    public static function numberRow(string $namaData): int
    {
        return self::dataset($namaData)['number_row'];
    }

    public static function dataStart(string $namaData): int
    {
        return self::dataset($namaData)['data_start'];
    }
}
