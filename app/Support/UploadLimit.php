<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Batas ukuran berkas unggahan yang dipakai bersama oleh aturan validasi,
 * label formulir, dan penanganan PostTooLargeException.
 */
class UploadLimit
{
    /**
     * Batas dalam kilobyte untuk aturan validasi "max".
     */
    public static function kilobytes(string $key): int
    {
        return self::megabytes($key) * 1024;
    }

    /**
     * Batas dalam megabyte sesuai config/upload.php.
     */
    public static function megabytes(string $key): int
    {
        return (int) config("upload.{$key}", 0);
    }

    /**
     * Pesan validasi untuk berkas yang melebihi batas.
     */
    public static function validationMessage(string $key): string
    {
        return 'Ukuran file maksimal '.self::megabytes($key).' MB.';
    }

    public static function postTooLargeMessage(string $key): string
    {
        $postBytes = ini_parse_quantity((string) ini_get('post_max_size'));
        $fileBytes = ini_parse_quantity((string) ini_get('upload_max_filesize'));
        $applicationMb = self::megabytes($key);
        $applicationBytes = $applicationMb * 1048576;
        $serverLimit = $postBytes >= 1048576
            ? rtrim(rtrim(number_format($postBytes / 1048576, 2, ',', '.'), '0'), ',').' MB'
            : $postBytes.' byte';

        $message = 'Ukuran permintaan unggahan melebihi batas server PHP ('.$serverLimit.'). '
            .'Batas berkas aplikasi adalah '.$applicationMb.' MB. ';

        if (($postBytes > 0 && $postBytes <= $applicationBytes)
            || ($fileBytes > 0 && $fileBytes < $applicationBytes)) {
            return $message.'Konfigurasi server belum mendukung batas unggah aplikasi. Hubungi administrator.';
        }

        return $message.'Kompres atau pecah berkasnya, lalu kirim ulang.';
    }

    /**
     * Kunci batas yang berlaku untuk path permintaan yang ditolak PHP.
     */
    public static function keyForPath(string $path): string
    {
        $path = trim($path, '/');

        return match (true) {
            str_contains($path, 'templates/monthly') => 'monthly_template',
            str_contains($path, 'templates/quarterly') => 'quarterly_template',
            str_starts_with($path, 'admin/wilayah') => 'master_wilayah_csv',
            str_contains($path, 'monthly-submissions') => 'monthly_submission',
            default => 'quarterly_submission',
        };
    }

    /**
     * Alamat kembali yang aman untuk pengguna setelah unggahan ditolak.
     *
     * Permintaan yang ditolak ValidatePostSize terjadi sebelum sesi dimulai,
     * sehingga pesan tidak dapat di-flash ke session. Penanda dikirim lewat
     * query string dan ditampilkan oleh partial unggah.
     */
    public static function backUrl(Request $request, string $flag = 'post_too_large'): string
    {
        $target = self::safeReferer($request) ?? route('dashboard');
        $separator = str_contains($target, '?') ? '&' : '?';

        return $target.$separator.'upload_error='.$flag;
    }

    /**
     * Referer hanya dipakai bila host-nya sama dengan host permintaan.
     */
    private static function safeReferer(Request $request): ?string
    {
        $referer = $request->headers->get('referer');

        if (! is_string($referer) || $referer === '') {
            return null;
        }

        $parts = parse_url($referer);

        if (! isset($parts['scheme'], $parts['host']) || ! in_array($parts['scheme'], ['http', 'https'], true)) {
            return null;
        }

        return strcasecmp($parts['host'], $request->getHost()) === 0 ? $referer : null;
    }
}
