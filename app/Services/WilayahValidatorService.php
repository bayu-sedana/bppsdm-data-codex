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
        $normalized = [
            'provinsi' => $this->normalize($provinsi),
            'kab_kota' => $this->normalize($kabKota),
            'kecamatan' => $this->normalize($kecamatan),
            'desa' => $this->normalize($desa),
        ];

        $query = DB::table('master_wilayahs');

        if (! (clone $query)->where('provinsi', $normalized['provinsi'])->exists()) {
            throw new DomainException("Provinsi '{$normalized['provinsi']}' tidak ditemukan pada master wilayah.");
        }

        if (! (clone $query)->where('provinsi', $normalized['provinsi'])->where('kab_kota', $normalized['kab_kota'])->exists()) {
            throw new DomainException("Kabupaten/Kota '{$normalized['kab_kota']}' tidak ditemukan di Provinsi '{$normalized['provinsi']}'.");
        }

        if (! (clone $query)->where('provinsi', $normalized['provinsi'])->where('kab_kota', $normalized['kab_kota'])->where('kecamatan', $normalized['kecamatan'])->exists()) {
            throw new DomainException("Kecamatan '{$normalized['kecamatan']}' tidak ditemukan di Kabupaten/Kota '{$normalized['kab_kota']}'.");
        }

        if (! (clone $query)->where($normalized)->exists()) {
            throw new DomainException("Desa/Kelurahan '{$normalized['desa']}' tidak ditemukan di Kecamatan '{$normalized['kecamatan']}'.");
        }

        return $normalized;
    }

    public function normalize(?string $value): string
    {
        return mb_strtoupper(trim((string) $value), 'UTF-8');
    }
}
