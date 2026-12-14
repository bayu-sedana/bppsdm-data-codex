<?php

namespace App\Services;

use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Support\QuarterlyImportLayout;
use App\Support\TemplateDataArea;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

class QuarterlyTemplateGenerator
{
    public function __construct(
        private readonly QuarterlyTemplateParser $parser,
        private readonly PreviousPeriodTemplateData $previousData,
    ) {}

    public function generate(QuarterlyTemplate $template, int $year, int $quarter, ?QuarterlySubmission $previous = null): string
    {
        $this->ensureMemoryCapacity();

        if ($quarter < 1 || $quarter > 4) {
            throw new RuntimeException('Triwulan harus bernilai 1 sampai 4.');
        }

        $sourcePath = Storage::disk('local')->path($template->file_path);
        if (! is_file($sourcePath)) {
            throw new RuntimeException('File template aktif tidak ditemukan di penyimpanan.');
        }

        $structure = $this->parser->parse($sourcePath);
        $workbook = IOFactory::load($sourcePath);

        try {
            $sheet = $this->visibleSheet($workbook->getAllSheets());
            $sheet->setCellValue('A2', sprintf('Periode: Triwulan %d Tahun %04d', $quarter, $year));

            $numberRow = $structure['number_row'];
            $dataStartRow = $numberRow + 1;
            $separatorColumn = count($structure['columns']) + 1;
            $sourceColumns = $this->sourceColumns($sheet, $separatorColumn, $numberRow, $structure['columns']);
            $lastExistingRow = max($dataStartRow, $sheet->getHighestDataRow());
            TemplateDataArea::clear($sheet, $dataStartRow, count($structure['columns']));

            foreach ($sourceColumns as $columnName => $sourceColumn) {
                $values = $template->references()
                    ->where('column_name', $columnName)
                    ->orderBy('id')
                    ->pluck('allowed_value')
                    ->all();

                for ($row = $dataStartRow; $row <= $lastExistingRow; $row++) {
                    $sheet->getCell([$sourceColumn, $row])->setValue(null);
                }

                if ($values === [] || in_array($columnName, QuarterlyTemplateParser::MANUAL_WILAYAH_COLUMNS, true)) {
                    continue;
                }

                $sourceLetter = Coordinate::stringFromColumnIndex($sourceColumn);
                $sheet->fromArray(array_map(fn (string $value): array => [$value], $values), null, $sourceLetter.$dataStartRow);
                $lastReferenceRow = $dataStartRow + count($values) - 1;
                $dataColumn = array_search($columnName, $structure['columns'], true);

                if ($dataColumn === false) {
                    throw new RuntimeException("Kolom data {$columnName} tidak ditemukan pada struktur template.");
                }

                $validation = new DataValidation;
                $validation->setType(DataValidation::TYPE_LIST)
                    ->setErrorStyle(DataValidation::STYLE_STOP)
                    ->setAllowBlank(false)
                    ->setShowErrorMessage(true)
                    ->setShowDropDown(true)
                    ->setErrorTitle('Nilai tidak valid')
                    ->setError('Pilih nilai yang tersedia pada daftar.')
                    ->setPromptTitle($columnName)
                    ->setPrompt('Pilih nilai dari daftar referensi.')
                    ->setShowInputMessage(true)
                    ->setFormula1("\${$sourceLetter}\${$dataStartRow}:\${$sourceLetter}\${$lastReferenceRow}");

                $dataLetter = Coordinate::stringFromColumnIndex($dataColumn + 1);
                $sheet->setDataValidation("{$dataLetter}{$dataStartRow}:{$dataLetter}100000", $validation);
            }

            if ($previous) {
                $this->fillPreviousData($sheet, $previous, $structure['columns']);
            }

            $directory = storage_path('app/private/generated-quarterly');
            File::ensureDirectoryExists($directory);
            $temporaryPath = tempnam($directory, 'quarterly-');
            if ($temporaryPath === false) {
                throw new RuntimeException('File sementara tidak dapat dibuat.');
            }

            $outputPath = $temporaryPath.'.xlsx';
            @unlink($temporaryPath);
            try {
                (new Xlsx($workbook))->save($outputPath);
            } catch (\Throwable $exception) {
                @unlink($outputPath);

                throw $exception;
            }

            return $outputPath;
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    /** @param array<int, string> $columns */
    private function fillPreviousData(Worksheet $sheet, QuarterlySubmission $previous, array $columns): void
    {
        $rowNumber = QuarterlyImportLayout::dataStart($previous->nama_data);
        $rows = $this->previousData->quarterlyRows($previous)->select(['id', ...$columns])->lazyById();

        foreach ($rows as $row) {
            foreach ($columns as $offset => $column) {
                if ($row->{$column} !== null) {
                    $sheet->setCellValueExplicit([$offset + 1, $rowNumber], $row->{$column}, DataType::TYPE_STRING);
                }
            }
            $rowNumber++;
        }
    }

    private function ensureMemoryCapacity(): void
    {
        $current = trim((string) ini_get('memory_limit'));
        if ($current === '-1') {
            return;
        }

        $unit = mb_strtolower(substr($current, -1));
        $value = (int) $current;
        $bytes = match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => $value,
        };

        if ($bytes < 1024 * 1024 * 1024 && ini_set('memory_limit', '1024M') === false) {
            throw new RuntimeException('Generator template triwulanan membutuhkan memory_limit PHP minimal 1 GB.');
        }
    }

    /** @param array<int, Worksheet> $sheets */
    private function visibleSheet(array $sheets): Worksheet
    {
        $visible = array_values(array_filter(
            $sheets,
            fn (Worksheet $sheet): bool => $sheet->getSheetState() === Worksheet::SHEETSTATE_VISIBLE,
        ));

        if (count($visible) !== 1) {
            throw new RuntimeException('Template triwulanan harus memiliki tepat satu sheet visible.');
        }

        return $visible[0];
    }

    /**
     * @param  array<int, string>  $columns
     * @return array<string, int>
     */
    private function sourceColumns(Worksheet $sheet, int $separatorColumn, int $numberRow, array $columns): array
    {
        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        $result = [];

        for ($column = $separatorColumn + 1; $column <= $highestColumn; $column++) {
            $ordinal = filter_var($sheet->getCell([$column, $numberRow])->getFormattedValue(), FILTER_VALIDATE_INT);
            if ($ordinal !== false && isset($columns[$ordinal - 1])) {
                $result[$columns[$ordinal - 1]] ??= $column;
            }
        }

        if ($result === []) {
            throw new RuntimeException('Tabel Source tidak ditemukan pada template triwulanan.');
        }

        return $result;
    }
}
