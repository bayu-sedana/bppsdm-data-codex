<?php

namespace App\Jobs;

use App\Models\QuarterlySubmission;
use App\Services\QuarterlyDataReadFilter;
use App\Services\QuarterlyLinkValidatorService;
use App\Services\QuarterlyTemplateParser;
use App\Services\SpreadsheetWorkbookLoader;
use App\Services\WilayahValidatorService;
use App\Support\NikNormalizer;
use App\Support\QuarterlyImportLayout;
use DomainException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use Throwable;

class ImportQuarterlyExcelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout;

    /**
     * Kolom wilayah yang tidak diperiksa terhadap referensi template, karena
     * hierarki master wilayah sudah menjadi acuan tunggalnya.
     *
     * @var array<int, string>
     */
    private const WILAYAH_REFERENCE_COLUMNS = [
        'provinsi', 'kab_kota', 'kota_kab', 'kecamatan', 'desa', 'desa_kel', 'alamat_kecamatan', 'alamat_desa',
    ];

    private const WILAYAH_COLUMNS = [
        'KELOMPOK_DISULUH' => ['provinsi' => 'provinsi', 'kab_kota' => 'kab_kota', 'kecamatan' => 'alamat_kecamatan', 'desa' => 'alamat_desa'],
        'MASYARAKAT_DILATIH' => ['provinsi' => 'provinsi', 'kab_kota' => 'kab_kota'],
        'PESERTA_DIDIK' => ['provinsi' => 'provinsi', 'kab_kota' => 'kota_kab', 'kecamatan' => 'kecamatan', 'desa' => 'desa_kel'],
    ];

    public function __construct(public QuarterlySubmission $submission)
    {
        $this->onQueue('excel-imports');
        $this->timeout = (int) config('import.timeout', 1800);
    }

    /** @var array<string, array{table: string, nik: string, number_row: int, data_start: int}> */
    private const DATASETS = QuarterlyImportLayout::DATASETS;

    public function handle(
        WilayahValidatorService $wilayahValidator,
        QuarterlyLinkValidatorService $linkValidator,
        SpreadsheetWorkbookLoader $loader,
    ): void {
        $submission = $this->submission->fresh();

        if (! $submission) {
            return;
        }

        $submission->update([
            'import_status' => 'processing',
            'enrichment_status' => 'pending',
            'error_message' => null,
            'total_rows' => 0,
            'processed_rows' => 0,
            'link_check_status' => 'pending',
            'link_check_cursor' => 0,
            'link_check_total' => 0,
            'link_check_failed' => 0,
            'link_check_checked_at' => null,
            'failed_rows' => 0,
        ]);

        DB::table('quarterly_link_failures')
            ->where('quarterly_submission_id', $submission->getKey())
            ->delete();

        DB::table('quarterly_import_rows')
            ->where('quarterly_submission_id', $submission->getKey())
            ->delete();

        $workbook = null;

        try {
            $dataset = self::DATASETS[$submission->nama_data]
                ?? throw new DomainException("Dataset {$submission->nama_data} belum didukung untuk impor.");
            $columns = QuarterlyTemplateParser::STANDARD_COLUMNS[$submission->nama_data];
            $workbook = $this->loadWorkbook($submission, count($columns), $loader);
            $parsed = $this->parseAndValidate($workbook, $submission, $columns, $dataset, $wilayahValidator, $linkValidator);

            if ($parsed['failure_count'] > 0) {
                throw new DomainException(
                    $this->failureSummary($submission, $parsed['failure_count'], $parsed['failure_samples']),
                );
            }

            $rows = $parsed['rows'];
            $totalRows = count($rows);
            $submission->update(['total_rows' => $totalRows]);

            DB::transaction(function () use ($submission, $rows, $totalRows, $dataset): void {
                QuarterlySubmission::query()->lockForUpdate()->findOrFail($submission->getKey());

                $previousIds = QuarterlySubmission::query()
                    ->where('satker_id', $submission->satker_id)
                    ->where('nama_data', $submission->nama_data)
                    ->where('tahun', $submission->tahun)
                    ->where('triwulan', $submission->triwulan)
                    ->where('import_status', 'success')
                    ->whereKeyNot($submission->getKey())
                    ->lockForUpdate()
                    ->pluck('id');

                if ($previousIds->isNotEmpty()) {
                    QuarterlySubmission::query()->whereKey($previousIds)->delete();
                }

                DB::table($dataset['table'])
                    ->where('quarterly_submission_id', $submission->getKey())
                    ->delete();

                $timestamp = now();
                foreach (array_chunk($rows, 250) as $chunk) {
                    DB::table($dataset['table'])->insert(array_map(
                        fn (array $row): array => [
                            'quarterly_submission_id' => $submission->getKey(),
                            ...$row,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ],
                        $chunk,
                    ));
                }

                $submission->update([
                    'import_status' => 'success',
                    'enrichment_status' => config('services.kusuka.check_enabled', true) ? 'pending' : 'completed',
                    'error_message' => null,
                    'processed_rows' => $totalRows,
                    'failed_rows' => 0,
                ]);

                DB::table('quarterly_import_rows')
                    ->where('quarterly_submission_id', $submission->getKey())
                    ->delete();
            }, 3);

            if (config('services.kusuka.check_enabled', true)) {
                EnrichKusukaNikJob::dispatch($submission->fresh());
            }

            if (config('services.link_check.enabled', true) && $linkValidator->columnsFor($submission->nama_data) !== []) {
                CheckQuarterlyLinksJob::dispatch($submission->fresh());
            }
        } catch (Throwable $exception) {
            if (! $exception instanceof DomainException) {
                report($exception);
            }

            $submission->fresh()?->update([
                'import_status' => 'failed',
                'error_message' => $exception->getMessage(),
            ]);
        } finally {
            $workbook?->disconnectWorksheets();
        }
    }

    private function loadWorkbook(QuarterlySubmission $submission, int $columnCount, SpreadsheetWorkbookLoader $loader): Spreadsheet
    {
        if (! $submission->file_path || ! Storage::disk('local')->exists($submission->file_path)) {
            throw new RuntimeException('File upload tidak ditemukan pada penyimpanan lokal.');
        }

        return $loader->load(
            Storage::disk('local')->path($submission->file_path),
            new QuarterlyDataReadFilter($columnCount),
        );
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array{table: string, nik: string, number_row: int, data_start: int}  $dataset
     * @return array{rows: array<int, array<string, string|null>>, row_numbers: array<int, int>, failure_count: int, failure_samples: array<int, array{row_number: int, gagal_import: string}>}
     */
    private function parseAndValidate(
        Spreadsheet $workbook,
        QuarterlySubmission $submission,
        array $columns,
        array $dataset,
        WilayahValidatorService $wilayahValidator,
        QuarterlyLinkValidatorService $linkValidator,
    ): array {
        $visibleSheets = array_values(array_filter(
            $workbook->getAllSheets(),
            fn (Worksheet $sheet): bool => $sheet->getSheetState() === Worksheet::SHEETSTATE_VISIBLE,
        ));

        if (count($visibleSheets) !== 1) {
            throw new DomainException('File triwulanan harus memiliki tepat satu sheet yang visible.');
        }

        $sheet = $visibleSheets[0];
        if ($this->datasetCode($sheet->getTitle()) !== $submission->nama_data) {
            throw new DomainException("Nama sheet harus {$submission->nama_data}.");
        }
        if (trim((string) $sheet->getCell('A1')->getFormattedValue()) === '' || trim((string) $sheet->getCell('A2')->getFormattedValue()) === '') {
            throw new DomainException('Judul baris 1 dan periode baris 2 wajib terisi.');
        }
        if (! $this->rowIsEmpty($sheet, 3, count($columns))) {
            throw new DomainException('Baris 3 harus kosong.');
        }

        foreach ($columns as $offset => $column) {
            $actual = trim((string) $sheet->getCell([$offset + 1, $dataset['number_row']])->getFormattedValue());
            if ($actual !== (string) ($offset + 1)) {
                throw new DomainException("Struktur {$submission->nama_data} tidak sesuai: nomor kolom {$column} harus berada di baris {$dataset['number_row']}.");
            }
        }
        for ($row = $dataset['number_row'] + 1; $row < $dataset['data_start']; $row++) {
            if (! $this->rowIsEmpty($sheet, $row, count($columns))) {
                throw new DomainException("Baris data {$submission->nama_data} harus dimulai pada baris {$dataset['data_start']}.");
            }
        }

        $result = [];
        $rowNumbers = [];
        $rowBuffer = [];
        $failureCount = 0;
        $failureSamples = [];
        $seenLinks = [];
        $references = $this->templateReferences($submission);
        $wilayahMemo = [];

        $examinedEstimate = max(0, $sheet->getHighestDataRow() - $dataset['data_start'] + 1);
        $submission->update(['total_rows' => $examinedEstimate, 'processed_rows' => 0]);

        $examined = 0;
        $progressInterval = max(1, (int) config('import.progress_interval', 250));
        $rowFlushSize = max(1, (int) config('import.chunk_size', 500));

        foreach ($sheet->getRowIterator($dataset['data_start']) as $worksheetRow) {
            $rowNumber = $worksheetRow->getRowIndex();
            $values = array_fill(0, count($columns), '');
            $hasData = false;
            $cellIterator = $worksheetRow->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(true);

            foreach ($cellIterator as $cell) {
                $columnIndex = Coordinate::columnIndexFromString($cell->getColumn());
                if ($columnIndex > count($columns)) {
                    continue;
                }

                $value = trim((string) $cell->getFormattedValue());
                $values[$columnIndex - 1] = $value;
                $hasData = $hasData || $value !== '';
            }

            if (! $hasData) {
                continue;
            }

            $examined++;

            if ($examined % $progressInterval === 0) {
                $submission->update(['processed_rows' => $examined]);
            }

            $rawRow = array_combine($columns, $values);
            $row = $this->normalizeNikColumns($rawRow);
            $errors = [];

            $nik = $row[$dataset['nik']];
            if (! preg_match('/^[0-9]{16}$/D', $nik)) {
                $errors[] = "kolom {$dataset['nik']}: NIK wajib tepat 16 digit angka";
            }

            [$wilayah, $wilayahErrors] = $this->wilayahValues($submission->nama_data, $row);
            $errors = [...$errors, ...$wilayahErrors];

            $normalized = [];
            if ($wilayah !== []) {
                $memoKey = implode('|', $wilayah);
                if (! array_key_exists($memoKey, $wilayahMemo)) {
                    $wilayahMemo[$memoKey] = $wilayahValidator->analyze($wilayah);
                }
                $analysis = $wilayahMemo[$memoKey];
                $errors = [...$errors, ...$analysis['errors']];
                $normalized = $analysis['normalized'];
                $this->applyNormalizedWilayah($submission->nama_data, $rawRow, $analysis['matched']);
            }

            $errors = [...$errors, ...$this->referenceErrors($row, $references)];
            $errors = [
                ...$errors,
                ...$linkValidator->errors($submission->nama_data, $row, $rowNumber, $seenLinks),
            ];

            if ($errors !== []) {
                $message = implode(' | ', $errors);
                $failureCount++;

                if (count($failureSamples) < 3) {
                    $failureSamples[] = ['row_number' => $rowNumber, 'gagal_import' => $message];
                }

                $rowBuffer[] = ['row_number' => $rowNumber, 'payload' => $rawRow, 'gagal_import' => $message];
            } else {
                $this->applyNormalizedWilayah($submission->nama_data, $row, $normalized);

                $result[] = array_map(fn (string $value): ?string => $value !== '' ? $value : null, $row);
                $rowNumbers[] = $rowNumber;
                $rowBuffer[] = ['row_number' => $rowNumber, 'payload' => $rawRow, 'gagal_import' => null];
            }

            if (count($rowBuffer) >= $rowFlushSize) {
                $this->storeExaminedRows($submission, $rowBuffer);
                $rowBuffer = [];
            }
        }

        if ($rowBuffer !== []) {
            $this->storeExaminedRows($submission, $rowBuffer);
        }

        $submission->update(['total_rows' => $examined, 'processed_rows' => $examined, 'failed_rows' => $failureCount]);

        return [
            'rows' => $result,
            'row_numbers' => $rowNumbers,
            'failure_count' => $failureCount,
            'failure_samples' => $failureSamples,
        ];
    }

    /**
     * Membuang kutip dan spasi tak terlihat di awal nilai pada kolom NIK.
     *
     * @param  array<string, string>  $row
     * @return array<string, string>
     */
    private function normalizeNikColumns(array $row): array
    {
        foreach ($row as $column => $value) {
            if (NikNormalizer::isNikColumn($column)) {
                $row[$column] = NikNormalizer::normalize($value);
            }
        }

        return $row;
    }

    /** @param array<string, string> $row @return array<string, string> */
    /**
     * @param  array<string, string>  $row
     * @return array{array<string, string>, array<int, string>} nilai wilayah dan kesalahan kolom kosong
     */
    private function wilayahValues(string $namaData, array $row): array
    {
        $mapping = self::WILAYAH_COLUMNS[$namaData];

        $wilayah = [];
        $errors = [];

        foreach ($mapping as $level => $column) {
            if (($row[$column] ?? '') === '') {
                $errors[] = "kolom {$column}: wilayah wajib diisi";
            }

            $wilayah[$level] = $row[$column] ?? '';
        }

        return [$wilayah, $errors];
    }

    /**
     * Referensi nilai yang sah untuk setiap kolom pada template aktif.
     *
     * @return array<string, array<string, true>>
     */
    private function templateReferences(QuarterlySubmission $submission): array
    {
        if (! $submission->quarterly_template_id) {
            return [];
        }

        $references = [];

        foreach (DB::table('quarterly_template_references')
            ->where('quarterly_template_id', $submission->quarterly_template_id)
            ->get(['column_name', 'allowed_value']) as $reference) {
            $value = mb_strtoupper(trim((string) $reference->allowed_value), 'UTF-8');

            if ($value !== '') {
                $references[$reference->column_name][$value] = true;
            }
        }

        return $references;
    }

    /**
     * Memeriksa nilai baris terhadap referensi template. Kolom wilayah
     * dikecualikan karena hierarki master wilayah menjadi acuan tunggalnya.
     *
     * @param  array<string, string>  $row
     * @param  array<string, array<string, true>>  $references
     * @return array<int, string>
     */
    private function referenceErrors(array $row, array $references): array
    {
        $errors = [];

        foreach ($references as $column => $allowed) {
            if (in_array($column, self::WILAYAH_REFERENCE_COLUMNS, true)) {
                continue;
            }

            $value = trim((string) ($row[$column] ?? ''));

            if ($value === '') {
                continue;
            }

            if (! isset($allowed[mb_strtoupper($value, 'UTF-8')])) {
                $errors[] = "kolom {$column}: nilai '{$value}' tidak terdaftar pada referensi";
            }
        }

        return $errors;
    }

    /**
     * Menyimpan baris yang diperiksa beserta nilai mentahnya. Nilai gagal_import
     * null menandai baris yang lolos validasi.
     *
     * @param  array<int, array{row_number: int, payload: array<string, string>, gagal_import: string|null}>  $rows
     */
    private function storeExaminedRows(QuarterlySubmission $submission, array $rows): void
    {
        $timestamp = now();

        foreach (array_chunk($rows, 250) as $chunk) {
            DB::table('quarterly_import_rows')->insert(array_map(
                fn (array $row): array => [
                    'quarterly_submission_id' => $submission->getKey(),
                    'row_number' => $row['row_number'],
                    'payload' => json_encode($row['payload'], JSON_UNESCAPED_UNICODE),
                    'gagal_import' => $row['gagal_import'],
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ],
                $chunk,
            ));
        }
    }

    /**
     * Ringkasan singkat untuk kolom error_message dengan pemisah garis
     * vertikal, sejalan dengan isi kolom gagal_import pada berkas kerja.
     *
     * @param  array<int, array{row_number: int, gagal_import: string}>  $samples
     */
    private function failureSummary(QuarterlySubmission $submission, int $count, array $samples): string
    {
        $messages = array_map(
            fn (array $sample): string => "Sheet {$submission->nama_data} baris {$sample['row_number']} {$sample['gagal_import']}",
            $samples,
        );

        $summary = $count.' baris gagal validasi. '.implode(' | ', $messages);

        if ($count > count($samples)) {
            $summary .= ' | dan '.($count - count($samples)).' baris lainnya';
        }

        return $summary.'. Unduh berkas kerja untuk panduan perbaikan.';
    }

    /** @param array<string, string> $row @param array<string, string> $normalized */
    private function applyNormalizedWilayah(string $namaData, array &$row, array $normalized): void
    {
        $mapping = self::WILAYAH_COLUMNS[$namaData];
        foreach ($mapping as $level => $column) {
            if (array_key_exists($level, $normalized)) {
                $row[$column] = $normalized[$level];
            }
        }
    }

    private function rowIsEmpty(Worksheet $sheet, int $row, int $columnCount): bool
    {
        for ($column = 1; $column <= $columnCount; $column++) {
            if (trim((string) $sheet->getCell([$column, $row])->getFormattedValue()) !== '') {
                return false;
            }
        }

        return true;
    }

    private function datasetCode(string $sheetName): string
    {
        return Str::of($sheetName)->ascii()->upper()->replaceMatches('/[^A-Z0-9]+/', '_')->trim('_')->toString();
    }
}
