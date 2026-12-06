<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

class MonthlyTemplateParser
{
    /**
     * @return array{source_code: ?string, sheets: array<int, array{sheet_index: int, sheet_name: string, title_row_1: string, columns: array<int, array{column_index: int, column_name: string, wilayah_level: string, references: array<int, string>}>}>}
     */
    public function parse(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException('File template tidak ditemukan.');
        }

        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(false);
            $workbook = $reader->load($path);
        } catch (\Throwable $exception) {
            throw new RuntimeException('File Excel tidak dapat dibaca: '.$exception->getMessage(), previous: $exception);
        }

        try {
            if ($workbook->getSheetCount() < 2) {
                throw new RuntimeException('Template harus memiliki sheet Daftar Isi dan minimal satu sheet data.');
            }

            if ($this->normalizeHeader($workbook->getSheet(0)->getTitle()) !== 'daftar isi') {
                throw new RuntimeException('Sheet pertama harus bernama Daftar Isi.');
            }

            $sheets = [];
            $sourceCode = $this->readSourceCode($workbook->getSheetByName('__META'));

            foreach ($workbook->getWorksheetIterator() as $zeroBasedIndex => $sheet) {
                if ($zeroBasedIndex === 0 || $sheet->getSheetState() !== Worksheet::SHEETSTATE_VISIBLE) {
                    continue;
                }

                $sheets[] = $this->parseSheet($sheet, $zeroBasedIndex + 1);
            }

            if ($sheets === []) {
                throw new RuntimeException('Template tidak memiliki sheet data yang visible.');
            }

            return ['source_code' => $sourceCode, 'sheets' => $sheets];
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    private function readSourceCode(?Worksheet $sheet): ?string
    {
        if ($sheet === null) {
            return null;
        }

        for ($row = 1; $row <= min(20, $sheet->getHighestDataRow()); $row++) {
            if ($this->normalizeHeader((string) $sheet->getCell([1, $row])->getFormattedValue()) === 'source_code') {
                $value = mb_strtoupper(trim((string) $sheet->getCell([2, $row])->getFormattedValue()));

                return $value !== '' ? $value : null;
            }
        }

        return null;
    }

    /**
     * @return array{sheet_index: int, sheet_name: string, title_row_1: string, columns: array<int, array{column_index: int, column_name: string, wilayah_level: string, references: array<int, string>}>}
     */
    private function parseSheet(Worksheet $sheet, int $sheetIndex): array
    {
        $sheetName = trim($sheet->getTitle());
        $title = trim((string) $sheet->getCell('A1')->getFormattedValue());
        $period = trim((string) $sheet->getCell('A2')->getFormattedValue());

        if ($title === '' || $period === '') {
            throw new RuntimeException("Sheet {$sheetName}: judul baris 1 dan periode baris 2 wajib terisi.");
        }

        if (! $this->isRowEmpty($sheet, 3)) {
            throw new RuntimeException("Sheet {$sheetName}: baris 3 harus kosong.");
        }

        $highestColumnIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        $headers = [];
        $lastHeaderColumn = 0;

        for ($column = 1; $column <= $highestColumnIndex; $column++) {
            $header = trim((string) $sheet->getCell([$column, 4])->getFormattedValue());
            $headers[$column] = $header;

            if ($header !== '') {
                $lastHeaderColumn = $column;
            }
        }

        if ($lastHeaderColumn < 3) {
            throw new RuntimeException("Sheet {$sheetName}: header baris 4 tidak membentuk Tabel Data dan Tabel Source.");
        }

        $blankColumns = [];
        for ($column = 1; $column <= $lastHeaderColumn; $column++) {
            if ($headers[$column] === '') {
                $blankColumns[] = $column;
            }
        }

        if (count($blankColumns) !== 1 || $blankColumns[0] === 1 || $blankColumns[0] === $lastHeaderColumn) {
            throw new RuntimeException("Sheet {$sheetName}: Tabel Data dan Tabel Source harus dipisahkan tepat satu kolom kosong pada baris 4.");
        }

        $separator = $blankColumns[0];
        $sourceColumns = [];

        for ($column = $separator + 1; $column <= $lastHeaderColumn; $column++) {
            $sourceColumns[$this->normalizeHeader($headers[$column])] = $column;
        }

        $columns = [];
        for ($column = 1; $column < $separator; $column++) {
            $header = $headers[$column];
            $sourceColumn = $sourceColumns[$this->normalizeHeader($header)] ?? null;

            $columns[] = [
                'column_index' => $column,
                'column_name' => $header,
                'wilayah_level' => $this->detectWilayahLevel($header),
                'references' => $sourceColumn ? $this->readReferences($sheet, $sourceColumn) : [],
            ];
        }

        return [
            'sheet_index' => $sheetIndex,
            'sheet_name' => $sheetName,
            'title_row_1' => $title,
            'columns' => $columns,
        ];
    }

    private function isRowEmpty(Worksheet $sheet, int $row): bool
    {
        $highestColumnIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        for ($column = 1; $column <= $highestColumnIndex; $column++) {
            if (trim((string) $sheet->getCell([$column, $row])->getFormattedValue()) !== '') {
                return false;
            }
        }

        return true;
    }

    /** @return array<int, string> */
    private function readReferences(Worksheet $sheet, int $column): array
    {
        $values = [];

        for ($row = 5; $row <= $sheet->getHighestDataRow(); $row++) {
            $value = trim((string) $sheet->getCell([$column, $row])->getFormattedValue());

            if ($value !== '') {
                $values[$value] = true;
            }
        }

        return array_keys($values);
    }

    private function normalizeHeader(string $value): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($value)));
    }

    private function detectWilayahLevel(string $header): string
    {
        $normalized = $this->normalizeHeader(str_replace(['/', '_', '-'], ' ', $header));

        if (preg_match('/\b(provinsi|propinsi)\b/u', $normalized)) {
            return 'provinsi';
        }

        if (preg_match('/\b(kabupaten|kab)\b/u', $normalized) && preg_match('/\bkota\b/u', $normalized)) {
            return 'kab_kota';
        }

        if (preg_match('/\bkecamatan\b/u', $normalized)) {
            return 'kecamatan';
        }

        if (preg_match('/\b(desa|kelurahan)\b/u', $normalized)) {
            return 'desa';
        }

        return 'none';
    }
}
