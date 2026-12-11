<?php

namespace App\Services;

use DomainException;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\BaseReader;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use RuntimeException;
use Throwable;

/**
 * Membuka berkas Excel dengan batas dekompresi yang eksplisit.
 *
 * PhpSpreadsheet menurunkan batas anggota zip dari memory_limit dan hanya
 * memakai seperempatnya, sehingga file besar gagal dibaca walau batas unggah
 * sudah dinaikkan. Loader ini menetapkan batas dari config/import.php.
 */
class SpreadsheetWorkbookLoader
{
    public function load(string $path, ?IReadFilter $readFilter = null): Spreadsheet
    {
        if (! is_file($path)) {
            throw new RuntimeException('File upload tidak ditemukan pada penyimpanan lokal.');
        }

        try {
            $reader = IOFactory::createReaderForFile($path);

            if ($reader instanceof BaseReader) {
                $reader->setMaxLength($this->maxMemberBytes());
            }

            $reader->setReadDataOnly(false);
            $reader->setReadEmptyCells(false);

            if ($readFilter !== null) {
                $reader->setReadFilter($readFilter);
            }

            return $reader->load($path);
        } catch (SpreadsheetException $exception) {
            if (str_contains($exception->getMessage(), 'over the limit')) {
                throw new DomainException($this->tooLargeMessage($exception->getMessage()), previous: $exception);
            }

            throw new RuntimeException('File Excel tidak dapat dibaca: '.$exception->getMessage(), previous: $exception);
        } catch (Throwable $exception) {
            throw new RuntimeException('File Excel tidak dapat dibaca: '.$exception->getMessage(), previous: $exception);
        }
    }

    private function maxMemberBytes(): int
    {
        return (int) config('import.max_member_bytes', 512 * 1024 * 1024);
    }

    /**
     * Mengubah pesan zip mentah menjadi kalimat yang bisa dibaca pengguna.
     */
    private function tooLargeMessage(string $rawMessage): string
    {
        preg_match('/Zip member (\S+) expands to (\d+) bytes/', $rawMessage, $matches);

        $member = $matches[1] ?? 'salah satu bagian berkas';
        $bytes = isset($matches[2]) ? (int) $matches[2] : 0;
        $limit = $this->maxMemberBytes();

        $detail = $bytes > 0
            ? sprintf('Bagian %s berukuran %s MB, melebihi batas baca %s MB.', $member, $this->megabytes($bytes), $this->megabytes($limit))
            : sprintf('Isi berkas melebihi batas baca %s MB.', $this->megabytes($limit));

        return $detail.' Pecah berkas menjadi beberapa periode, lalu unggah ulang.';
    }

    private function megabytes(int $bytes): string
    {
        return number_format($bytes / 1048576, 1, ',', '.');
    }
}
