<?php

namespace App\Support;

/**
 * Membersihkan nilai NIK yang ditulis pengguna pada berkas Excel.
 *
 * Sebagian pengguna mengetik kutip tunggal di depan angka agar Excel
 * memperlakukannya sebagai teks. Kutip itu kadang tersimpan sebagai karakter
 * biasa, kadang berubah menjadi kutip tipografis karena autocorrect. Nilai
 * yang tersimpan harus bersih agar validasi 16 digit dan pencocokan cache
 * KUSUKA berjalan.
 */
class NikNormalizer
{
    /**
     * Karakter yang dibuang bila berada di awal nilai.
     *
     * Kutip lurus, kutip tipografis, backtick, dan aksen berasal dari kebiasaan
     * mengetik atau autocorrect. Spasi tak terlihat (NBSP, zero-width space,
     * BOM) ikut dibuang karena trim() bawaan PHP tidak menyentuhnya.
     */
    private const LEADING_NOISE = "/^[\s\x{00A0}\x{200B}\x{FEFF}'’‘`´\"“”]+/u";

    public static function normalize(?string $value): string
    {
        $value = (string) $value;
        $cleaned = preg_replace(self::LEADING_NOISE, '', $value);

        return trim($cleaned ?? $value);
    }

    /**
     * Menentukan apakah sebuah kolom menyimpan NIK.
     */
    public static function isNikColumn(string $column): bool
    {
        return preg_match('/(^|_)nik(_|$)/', $column) === 1;
    }
}
