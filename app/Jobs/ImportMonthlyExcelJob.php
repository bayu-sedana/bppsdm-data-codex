<?php

namespace App\Jobs;

use App\Models\MonthlyCell;
use App\Models\MonthlyRow;
use App\Models\MonthlySubmission;
use App\Services\WilayahValidatorService;
use DomainException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use Throwable;

class ImportMonthlyExcelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public MonthlySubmission $submission)
    {
        $this->onQueue('excel-imports');
    }

    public function handle(WilayahValidatorService $wilayahValidator): void
    {
        $submission = $this->submission->fresh();

        if (! $submission) {
            return;
        }

        $submission->update([
            'status' => 'processing',
            'error_message' => null,
            'total_rows' => 0,
            'processed_rows' => 0,
        ]);

        $workbook = null;

        try {
            $workbook = $this->loadWorkbook($submission);
            $parsedSheets = $this->parseAndValidate($workbook, $submission, $wilayahValidator);
            $totalRows = array_sum(array_map(fn (array $sheet): int => count($sheet['rows']), $parsedSheets));
            $submission->update(['total_rows' => $totalRows]);

            DB::transaction(function () use ($submission, $parsedSheets, $totalRows): void {
                MonthlySubmission::query()->lockForUpdate()->findOrFail($submission->getKey());

                $previousIds = MonthlySubmission::query()
                    ->where('satker_id', $submission->satker_id)
                    ->where('tahun', $submission->tahun)
                    ->where('bulan', $submission->bulan)
                    ->where('status', 'success')
                    ->whereKeyNot($submission->getKey())
                    ->lockForUpdate()
                    ->pluck('id');

                if ($previousIds->isNotEmpty()) {
                    MonthlySubmission::query()->whereKey($previousIds)->delete();
                }

                $submission->rows()->delete();

                foreach ($parsedSheets as $sheet) {
                    foreach ($sheet['rows'] as $rowData) {
                        $row = MonthlyRow::query()->create([
                            'monthly_submission_id' => $submission->getKey(),
                            'monthly_template_sheet_id' => $sheet['sheet_id'],
                            'row_number' => $rowData['row_number'],
                        ]);

                        $cells = [];
                        foreach ($rowData['cells'] as $columnId => $value) {
                            $cells[] = [
                                'monthly_row_id' => $row->getKey(),
                                'monthly_template_column_id' => $columnId,
                                'cell_value' => $value !== '' ? $value : null,
                            ];
                        }

                        MonthlyCell::query()->insert($cells);
                    }
                }

                $submission->update([
                    'status' => 'success',
                    'error_message' => null,
                    'processed_rows' => $totalRows,
                ]);
            }, 3);
        } catch (Throwable $exception) {
            if (! $exception instanceof DomainException) {
                report($exception);
            }
            $submission->fresh()?->update([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'processed_rows' => 0,
            ]);
        } finally {
            $workbook?->disconnectWorksheets();
        }
    }

    private function loadWorkbook(MonthlySubmission $submission): Spreadsheet
    {
        if (! $submission->file_path || ! Storage::disk('local')->exists($submission->file_path)) {
            throw new RuntimeException('File upload tidak ditemukan pada penyimpanan lokal.');
        }

        $path = Storage::disk('local')->path($submission->file_path);

        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(false);

            return $reader->load($path);
        } catch (Throwable $exception) {
            throw new RuntimeException('File Excel tidak dapat dibaca: '.$exception->getMessage(), previous: $exception);
        }
    }

    /**
     * @return array<int, array{sheet_id: int, rows: array<int, array{row_number: int, cells: array<int, string>}>}>
     */
    private function parseAndValidate(
        Spreadsheet $workbook,
        MonthlySubmission $submission,
        WilayahValidatorService $wilayahValidator,
    ): array {
        $template = $submission->template()->with('sheets.columns.references')->firstOrFail();

        if ($workbook->getSheetCount() < 2 || $this->normalize((string) $workbook->getSheet(0)->getTitle()) !== 'daftar isi') {
            throw new DomainException('Sheet pertama harus bernama Daftar Isi.');
        }

        $uploadedSheets = [];
        foreach ($workbook->getWorksheetIterator() as $index => $sheet) {
            if ($index > 0 && $sheet->getSheetState() === Worksheet::SHEETSTATE_VISIBLE) {
                $uploadedSheets[] = $sheet;
            }
        }

        $expectedNames = $template->sheets->pluck('sheet_name')->values()->all();
        $uploadedNames = array_map(fn (Worksheet $sheet): string => $sheet->getTitle(), $uploadedSheets);

        if ($uploadedNames !== $expectedNames) {
            throw new DomainException('Daftar atau urutan sheet tidak sesuai template. Diharapkan: '.implode(', ', $expectedNames).'.');
        }

        $result = [];

        foreach ($template->sheets->values() as $sheetOffset => $templateSheet) {
            $worksheet = $uploadedSheets[$sheetOffset];
            $columns = $templateSheet->columns->values();

            foreach ($columns as $offset => $column) {
                $actualHeader = trim((string) $worksheet->getCell([$offset + 1, 4])->getFormattedValue());
                if ($actualHeader !== $column->column_name) {
                    throw new DomainException("Sheet {$templateSheet->sheet_name} baris 4 kolom ".($offset + 1).": header '{$actualHeader}' tidak sesuai, seharusnya '{$column->column_name}'.");
                }
            }

            $separatorValue = trim((string) $worksheet->getCell([$columns->count() + 1, 4])->getFormattedValue());
            if ($separatorValue !== '') {
                throw new DomainException("Sheet {$templateSheet->sheet_name} baris 4: pemisah setelah Tabel Data harus satu kolom kosong.");
            }

            $allowedValues = [];
            foreach ($columns as $column) {
                if ($column->has_source_reference) {
                    $allowedValues[$column->getKey()] = array_fill_keys(
                        $column->references->pluck('allowed_value')->map(fn ($value) => trim((string) $value))->all(),
                        true,
                    );
                }
            }

            $rows = [];
            for ($rowNumber = 5; $rowNumber <= $worksheet->getHighestDataRow(); $rowNumber++) {
                $cells = [];
                $wilayah = [];
                $hasData = false;

                foreach ($columns as $offset => $column) {
                    $value = trim((string) $worksheet->getCell([$offset + 1, $rowNumber])->getFormattedValue());
                    $cells[$column->getKey()] = $value;
                    $hasData = $hasData || $value !== '';

                    if ($column->wilayah_level !== 'none') {
                        $wilayah[$column->wilayah_level] = $value;
                    }
                }

                if (! $hasData) {
                    continue;
                }

                foreach ($columns as $column) {
                    $value = $cells[$column->getKey()];

                    if ($column->wilayah_level !== 'none' && $value === '') {
                        throw new DomainException("Sheet {$templateSheet->sheet_name} baris {$rowNumber} kolom {$column->column_name}: wilayah wajib diisi.");
                    }

                    if ($value !== '' && isset($allowedValues[$column->getKey()]) && ! isset($allowedValues[$column->getKey()][$value])) {
                        throw new DomainException("Sheet {$templateSheet->sheet_name} baris {$rowNumber} kolom {$column->column_name}: nilai '{$value}' tidak terdaftar pada referensi database.");
                    }
                }

                try {
                    $normalizedWilayah = $wilayahValidator->validateAvailable($wilayah);
                } catch (DomainException $exception) {
                    throw new DomainException("Sheet {$templateSheet->sheet_name} baris {$rowNumber}: {$exception->getMessage()}", previous: $exception);
                }

                foreach ($columns as $column) {
                    if ($column->wilayah_level !== 'none' && isset($normalizedWilayah[$column->wilayah_level])) {
                        $cells[$column->getKey()] = $normalizedWilayah[$column->wilayah_level];
                    }
                }

                $rows[] = ['row_number' => $rowNumber, 'cells' => $cells];
            }

            $result[] = ['sheet_id' => $templateSheet->getKey(), 'rows' => $rows];
        }

        return $result;
    }

    private function normalize(string $value): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($value)));
    }
}
