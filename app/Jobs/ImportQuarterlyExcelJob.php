<?php

namespace App\Jobs;

use App\Models\QuarterlySubmission;
use App\Services\QuarterlyDataReadFilter;
use App\Services\QuarterlyLinkValidatorService;
use App\Services\QuarterlyTemplateParser;
use App\Services\WilayahValidatorService;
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
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use Throwable;

class ImportQuarterlyExcelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 3600;

    /** @var array<string, array{table: string, nik: string, number_row: int, data_start: int}> */
    private const DATASETS = [
        'KELOMPOK_DISULUH' => [
            'table' => 'quarterly_kelompok_disuluh', 'nik' => 'nik_ketua_kelompok',
            'number_row' => 6, 'data_start' => 7,
        ],
        'MASYARAKAT_DILATIH' => [
            'table' => 'quarterly_masyarakat_dilatih', 'nik' => 'nik',
            'number_row' => 5, 'data_start' => 6,
        ],
        'PESERTA_DIDIK' => [
            'table' => 'quarterly_peserta_didik', 'nik' => 'nik_kepala_keluarga',
            'number_row' => 5, 'data_start' => 7,
        ],
    ];

    public function __construct(public QuarterlySubmission $submission)
    {
        $this->onQueue('excel-imports');
    }

    public function handle(WilayahValidatorService $wilayahValidator, QuarterlyLinkValidatorService $linkValidator): void
    {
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
        ]);

        $workbook = null;

        try {
            $dataset = self::DATASETS[$submission->nama_data]
                ?? throw new DomainException("Dataset {$submission->nama_data} belum didukung untuk impor.");
            $columns = QuarterlyTemplateParser::STANDARD_COLUMNS[$submission->nama_data];
            $workbook = $this->loadWorkbook($submission, count($columns));
            $rows = $this->parseAndValidate($workbook, $submission, $columns, $dataset, $wilayahValidator, $linkValidator);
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
                ]);
            }, 3);

            if (config('services.kusuka.check_enabled', true)) {
                EnrichKusukaNikJob::dispatch($submission->fresh());
            }
        } catch (Throwable $exception) {
            if (! $exception instanceof DomainException) {
                report($exception);
            }

            $submission->fresh()?->update([
                'import_status' => 'failed',
                'error_message' => $exception->getMessage(),
                'processed_rows' => 0,
            ]);
        } finally {
            $workbook?->disconnectWorksheets();
        }
    }

    private function loadWorkbook(QuarterlySubmission $submission, int $columnCount): Spreadsheet
    {
        if (! $submission->file_path || ! Storage::disk('local')->exists($submission->file_path)) {
            throw new RuntimeException('File upload tidak ditemukan pada penyimpanan lokal.');
        }

        $path = Storage::disk('local')->path($submission->file_path);

        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(false);
            $reader->setReadEmptyCells(false);
            $reader->setReadFilter(new QuarterlyDataReadFilter($columnCount));

            return $reader->load($path);
        } catch (Throwable $exception) {
            throw new RuntimeException('File Excel tidak dapat dibaca: '.$exception->getMessage(), previous: $exception);
        }
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array{table: string, nik: string, number_row: int, data_start: int}  $dataset
     * @return array<int, array<string, string|null>>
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

            $row = array_combine($columns, $values);
            $nik = $row[$dataset['nik']];
            if (! preg_match('/^[0-9]{16}$/D', $nik)) {
                throw new DomainException("Sheet {$submission->nama_data} baris {$rowNumber} kolom {$dataset['nik']}: NIK wajib tepat 16 digit angka.");
            }

            $wilayah = $this->wilayahValues($submission->nama_data, $row, $rowNumber);
            try {
                $normalized = $wilayahValidator->validateAvailable($wilayah);
            } catch (DomainException $exception) {
                throw new DomainException("Sheet {$submission->nama_data} baris {$rowNumber}: {$exception->getMessage()}", previous: $exception);
            }
            $this->applyNormalizedWilayah($submission->nama_data, $row, $normalized);

            $result[] = array_map(fn (string $value): ?string => $value !== '' ? $value : null, $row);
            $rowNumbers[] = $rowNumber;
        }

        $linkValidator->assertValid($submission->nama_data, $result, $rowNumbers);
        $linkValidator->assertReachable($submission->nama_data, $result, $rowNumbers);

        return $result;
    }

    /** @param array<string, string> $row @return array<string, string> */
    private function wilayahValues(string $namaData, array $row, int $rowNumber): array
    {
        $mapping = match ($namaData) {
            'KELOMPOK_DISULUH', 'MASYARAKAT_DILATIH' => ['provinsi' => 'provinsi', 'kab_kota' => 'kab_kota'],
            'PESERTA_DIDIK' => ['provinsi' => 'provinsi', 'kab_kota' => 'kota_kab', 'kecamatan' => 'kecamatan', 'desa' => 'desa_kel'],
        };
        $wilayah = [];
        foreach ($mapping as $level => $column) {
            if ($row[$column] === '') {
                throw new DomainException("Sheet {$namaData} baris {$rowNumber} kolom {$column}: wilayah wajib diisi.");
            }
            $wilayah[$level] = $row[$column];
        }

        return $wilayah;
    }

    /** @param array<string, string> $row @param array<string, string> $normalized */
    private function applyNormalizedWilayah(string $namaData, array &$row, array $normalized): void
    {
        $mapping = match ($namaData) {
            'KELOMPOK_DISULUH', 'MASYARAKAT_DILATIH' => ['provinsi' => 'provinsi', 'kab_kota' => 'kab_kota'],
            'PESERTA_DIDIK' => ['provinsi' => 'provinsi', 'kab_kota' => 'kota_kab', 'kecamatan' => 'kecamatan', 'desa' => 'desa_kel'],
        };
        foreach ($mapping as $level => $column) {
            $row[$column] = $normalized[$level];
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
