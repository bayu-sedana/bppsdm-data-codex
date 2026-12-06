<?php

namespace App\Services;

use App\Models\MonthlyTemplate;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

class MonthlyTemplateGenerator
{
    public function generate(MonthlyTemplate $template, int $year, int $month): string
    {
        $sourcePath = Storage::disk('local')->path($template->file_path);
        if (! is_file($sourcePath)) {
            throw new RuntimeException('File template aktif tidak ditemukan di penyimpanan.');
        }

        $template->loadMissing('sheets.columns.references');
        $workbook = IOFactory::load($sourcePath);

        try {
            foreach ($template->sheets as $sheetDefinition) {
                $sheet = $workbook->getSheetByName($sheetDefinition->sheet_name);
                if ($sheet === null) {
                    throw new RuntimeException("Sheet {$sheetDefinition->sheet_name} tidak ditemukan pada file template.");
                }

                $sheet->setCellValue('A2', sprintf('Periode: %04d-%02d', $year, $month));
                $sourceColumns = $this->sourceColumns($sheet);

                foreach ($sheetDefinition->columns as $columnDefinition) {
                    if (! $columnDefinition->has_source_reference) {
                        continue;
                    }

                    $sourceColumn = $sourceColumns[$this->normalize($columnDefinition->column_name)] ?? null;
                    if ($sourceColumn === null) {
                        throw new RuntimeException("Kolom source {$columnDefinition->column_name} tidak ditemukan pada sheet {$sheet->getTitle()}.");
                    }

                    $values = $columnDefinition->references->sortBy('id')->pluck('allowed_value')->values()->all();
                    $sourceLetter = Coordinate::stringFromColumnIndex($sourceColumn);
                    $lastExistingRow = max(5, $sheet->getHighestDataRow());
                    for ($row = 5; $row <= $lastExistingRow; $row++) {
                        $sheet->getCell([$sourceColumn, $row])->setValue(null);
                    }

                    if ($values === []) {
                        continue;
                    }

                    $sheet->fromArray(array_map(fn (string $value): array => [$value], $values), null, $sourceLetter.'5');
                    $lastReferenceRow = count($values) + 4;
                    $validation = new DataValidation;
                    $validation->setType(DataValidation::TYPE_LIST)
                        ->setErrorStyle(DataValidation::STYLE_STOP)
                        ->setAllowBlank(false)
                        ->setShowErrorMessage(true)
                        ->setShowDropDown(true)
                        ->setErrorTitle('Nilai tidak valid')
                        ->setError('Pilih nilai yang tersedia pada daftar.')
                        ->setPromptTitle($columnDefinition->column_name)
                        ->setPrompt('Pilih nilai dari daftar referensi.')
                        ->setShowInputMessage(true)
                        ->setFormula1("\${$sourceLetter}\$5:\${$sourceLetter}\${$lastReferenceRow}");

                    $dataLetter = Coordinate::stringFromColumnIndex($columnDefinition->column_index);
                    $sheet->setDataValidation("{$dataLetter}5:{$dataLetter}5000", $validation);
                }
            }

            $directory = storage_path('app/private/generated-monthly');
            File::ensureDirectoryExists($directory);
            $temporaryPath = tempnam($directory, 'monthly-');
            if ($temporaryPath === false) {
                throw new RuntimeException('File sementara tidak dapat dibuat.');
            }
            $outputPath = $temporaryPath.'.xlsx';
            @unlink($temporaryPath);
            (new Xlsx($workbook))->save($outputPath);

            return $outputPath;
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    /** @return array<string, int> */
    private function sourceColumns(Worksheet $sheet): array
    {
        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        $separator = null;

        for ($column = 1; $column <= $highestColumn; $column++) {
            if (trim((string) $sheet->getCell([$column, 4])->getFormattedValue()) === '') {
                $separator = $column;
                break;
            }
        }

        if ($separator === null) {
            throw new RuntimeException("Kolom pemisah tidak ditemukan pada sheet {$sheet->getTitle()}.");
        }

        $columns = [];
        for ($column = $separator + 1; $column <= $highestColumn; $column++) {
            $header = trim((string) $sheet->getCell([$column, 4])->getFormattedValue());
            if ($header !== '') {
                $columns[$this->normalize($header)] = $column;
            }
        }

        return $columns;
    }

    private function normalize(string $value): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($value)));
    }
}
