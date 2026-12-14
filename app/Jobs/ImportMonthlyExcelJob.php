<?php

namespace App\Jobs;

use App\Models\MonthlyCell;
use App\Models\MonthlyImportRow;
use App\Models\MonthlyRow;
use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplate;
use App\Models\MonthlyTemplateSheet;
use App\Services\SpreadsheetWorkbookLoader;
use App\Services\WilayahValidatorService;
use DomainException;
use Generator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use Throwable;

class ImportMonthlyExcelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout;

    public function __construct(public MonthlySubmission $submission)
    {
        $this->onQueue('excel-imports');
        $this->timeout = (int) config('import.timeout', 1800);
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping('monthly-import:'.$this->submission->getKey()))
            ->expireAfter($this->timeout + 60)
            ->dontRelease()];
    }

    public function handle(WilayahValidatorService $wilayahValidator, SpreadsheetWorkbookLoader $loader): void
    {
        $submission = $this->submission->fresh();

        if (! $submission || $submission->status === 'success') {
            return;
        }

        $workbook = null;

        try {
            DB::transaction(function () use ($submission): void {
                $submission->update([
                    'status' => 'processing',
                    'error_message' => null,
                    'total_rows' => 0,
                    'processed_rows' => 0,
                    'failed_rows' => 0,
                ]);
                $submission->importRows()->delete();
            });

            $workbook = $this->loadWorkbook($submission, $loader);
            $template = $submission->template()->with('sheets.columns.references')->firstOrFail();
            $this->validateStructure($workbook, $template);
            $result = $this->scan($workbook, $template, $submission, $wilayahValidator);

            if ($result['failed'] > 0) {
                $submission->update([
                    'status' => 'failed',
                    'error_message' => $this->failureSummary($result['failed'], $result['samples']),
                    'total_rows' => $result['examined'],
                    'processed_rows' => $result['examined'],
                    'failed_rows' => $result['failed'],
                ]);

                return;
            }

            $this->publish($submission, $result['examined']);
        } catch (Throwable $exception) {
            if (! $exception instanceof DomainException) {
                report($exception);
            }
            $this->failed($exception);
        } finally {
            $workbook?->disconnectWorksheets();
        }
    }

    public function failed(Throwable $exception): void
    {
        DB::transaction(function () use ($exception): void {
            $submission = MonthlySubmission::query()->lockForUpdate()->find($this->submission->getKey());
            if (! $submission || ! in_array($submission->status, ['pending', 'processing'], true)) {
                return;
            }

            $submission->importRows()->delete();
            $submission->update([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'total_rows' => 0,
                'processed_rows' => 0,
                'failed_rows' => 0,
            ]);
        });
    }

    private function loadWorkbook(MonthlySubmission $submission, SpreadsheetWorkbookLoader $loader): Spreadsheet
    {
        if (! $submission->file_path || ! Storage::disk('local')->exists($submission->file_path)) {
            throw new RuntimeException('File upload tidak ditemukan pada penyimpanan lokal.');
        }

        return $loader->load(Storage::disk('local')->path($submission->file_path));
    }

    private function validateStructure(Spreadsheet $workbook, MonthlyTemplate $template): void
    {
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
            if ($separatorValue !== '' && $separatorValue !== MonthlyImportRow::GAGAL_COLUMN) {
                throw new DomainException("Sheet {$templateSheet->sheet_name} baris 4: pemisah setelah Tabel Data harus kosong atau berisi header gagal_import.");
            }
        }
    }

    /** @return array{examined: int, failed: int, samples: list<string>} */
    private function scan(
        Spreadsheet $workbook,
        MonthlyTemplate $template,
        MonthlySubmission $submission,
        WilayahValidatorService $wilayahValidator,
    ): array {
        $examined = 0;
        $failed = 0;
        $samples = [];
        $buffer = [];
        $chunkSize = min(250, max(1, (int) config('import.chunk_size', 500)));
        $progressInterval = max(1, (int) config('import.progress_interval', 250));
        $regionLookup = $wilayahValidator->monthlyLookup($template->sheets->map(
            fn (MonthlyTemplateSheet $sheet): array => $sheet->columns->pluck('wilayah_level')->all(),
        ));

        foreach ($template->sheets as $definition) {
            $worksheet = $workbook->getSheetByName($definition->sheet_name);

            foreach ($this->inspectSheet($worksheet, $definition, $regionLookup, $wilayahValidator) as $rowNumber => $result) {
                $examined++;
                $message = $result['errors'] === [] ? null : implode(' | ', $result['errors']);

                if ($message !== null) {
                    $failed++;
                    if (count($samples) < 3) {
                        $samples[] = "Sheet {$definition->sheet_name} baris {$rowNumber} ".Str::limit($message, 500);
                    }
                }

                $buffer[] = [
                    'monthly_submission_id' => $submission->getKey(),
                    'monthly_template_sheet_id' => $definition->getKey(),
                    'row_number' => $rowNumber,
                    'payload' => json_encode($result['cells'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'gagal_import' => $message,
                ];
                if (count($buffer) === $chunkSize) {
                    MonthlyImportRow::query()->insert($buffer);
                    $buffer = [];
                }
                if ($examined % $progressInterval === 0) {
                    $submission->update(['processed_rows' => $examined]);
                }
            }
        }

        if ($buffer !== []) {
            MonthlyImportRow::query()->insert($buffer);
        }

        $submission->update(['total_rows' => $examined, 'processed_rows' => $examined]);

        return ['examined' => $examined, 'failed' => $failed, 'samples' => $samples];
    }

    /**
     * @param  array<string, array<string, string>>  $regionLookup
     * @return Generator<int, array{cells: array<int, string>, errors: list<string>}>
     */
    private function inspectSheet(
        Worksheet $worksheet,
        MonthlyTemplateSheet $definition,
        array $regionLookup,
        WilayahValidatorService $wilayahValidator,
    ): Generator {
        $allowedValues = [];
        $lastRow = 4;
        foreach ($definition->columns as $column) {
            $letter = Coordinate::stringFromColumnIndex($column->column_index);
            $lastRow = max($lastRow, $worksheet->getHighestDataRow($letter));

            if ($column->has_source_reference) {
                $referenceValues = $column->references->pluck('allowed_value')->map(fn ($value) => trim((string) $value));
                if ($column->wilayah_level !== 'none') {
                    $referenceValues = $referenceValues->map($wilayahValidator->comparisonKey(...));
                }

                $allowedValues[$column->getKey()] = array_fill_keys($referenceValues->all(), true);
            }
        }

        for ($rowNumber = 5; $rowNumber <= $lastRow; $rowNumber++) {
            $cells = [];
            $hasData = false;
            foreach ($definition->columns as $column) {
                $address = [$column->column_index, $rowNumber];
                $value = $worksheet->cellExists($address) ? trim((string) $worksheet->getCell($address)->getFormattedValue()) : '';
                $cells[$column->getKey()] = $value;
                $hasData = $hasData || $value !== '';
            }

            if (! $hasData) {
                continue;
            }

            yield $rowNumber => $this->inspectRow($definition, $cells, $allowedValues, $regionLookup, $wilayahValidator);
        }
    }

    /**
     * @param  array<int, string>  $cells
     * @param  array<int, array<string, true>>  $allowedValues
     * @param  array<string, array<string, string>>  $regionLookup
     * @return array{cells: array<int, string>, errors: list<string>}
     */
    private function inspectRow(
        MonthlyTemplateSheet $sheet,
        array $cells,
        array $allowedValues,
        array $regionLookup,
        WilayahValidatorService $wilayahValidator,
    ): array {
        $errors = [];
        $wilayah = [];
        $regionColumns = [];
        foreach ($sheet->columns as $column) {
            $id = $column->getKey();
            $value = $cells[$id];
            $level = $column->wilayah_level;
            $referenceKey = $value;
            if ($level !== 'none') {
                $wilayah[$level] = $value;
                $referenceKey = $wilayahValidator->comparisonKey($value);
            }

            if ($value === '') {
                if ($level !== 'none') {
                    $errors[] = "kolom {$column->column_name}: wilayah wajib diisi.";
                }

                continue;
            }

            if (isset($allowedValues[$id]) && ! isset($allowedValues[$id][$referenceKey])) {
                $errors[] = "kolom {$column->column_name}: nilai '{$value}' tidak terdaftar pada referensi database.";

                continue;
            }

            if ($level !== 'none') {
                $regionColumns[$id] = $column;
            }
        }

        $analysis = $wilayahValidator->analyzeMonthly($wilayah, $regionLookup);
        foreach ($regionColumns as $id => $column) {
            $canonical = $analysis['matched'][$column->wilayah_level] ?? null;
            if ($canonical === null) {
                continue;
            }

            if ($wilayahValidator->comparisonKey($cells[$id]) !== $wilayahValidator->comparisonKey($canonical)) {
                $errors[] = "kolom {$column->column_name}: nilai '{$cells[$id]}' tidak sesuai dengan hierarki master wilayah";

                continue;
            }

            $cells[$id] = $canonical;
        }

        return ['cells' => $cells, 'errors' => [...$errors, ...$analysis['errors']]];
    }

    private function publish(MonthlySubmission $submission, int $total): void
    {
        DB::transaction(function () use ($submission, $total): void {
            $submission->satker()->lockForUpdate()->firstOrFail();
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
            foreach ($submission->importRows()->lazyById() as $examined) {
                $row = MonthlyRow::query()->create([
                    'monthly_submission_id' => $submission->getKey(),
                    'monthly_template_sheet_id' => $examined->monthly_template_sheet_id,
                    'row_number' => $examined->row_number,
                ]);

                $cells = [];
                foreach ($examined->payload as $columnId => $value) {
                    $cells[] = [
                        'monthly_row_id' => $row->getKey(),
                        'monthly_template_column_id' => $columnId,
                        'cell_value' => $value !== '' ? $value : null,
                    ];
                }
                MonthlyCell::query()->insert($cells);
            }

            $submission->importRows()->delete();
            $submission->update(['status' => 'success', 'processed_rows' => $total]);
        }, 3);
    }

    /** @param list<string> $samples */
    private function failureSummary(int $count, array $samples): string
    {
        $summary = $count.' baris gagal validasi. '.implode(' | ', $samples);

        if ($count > count($samples)) {
            $summary .= ' | dan '.($count - count($samples)).' baris lainnya';
        }

        return $summary.' Unduh berkas kerja untuk memperbaiki data.';
    }

    private function normalize(string $value): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($value)));
    }
}
