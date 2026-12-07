<?php

namespace App\Services;

use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplateSheet;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MonthlyDataExportService
{
    /** @return array{path: string, filename: string} */
    public function generate(MonthlySubmission $submission, MonthlyTemplateSheet $templateSheet): array
    {
        $columns = $templateSheet->columns->sortBy('column_index')->values();
        abort_if($columns->isEmpty(), 422, 'Sheet template tidak memiliki kolom data.');

        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle($this->safeSheetName($templateSheet->sheet_name));
        $sheet->setShowGridlines(false);

        $lastColumn = Coordinate::stringFromColumnIndex($columns->count());
        $sheet->setCellValue('A1', $templateSheet->title_row_1 ?: $templateSheet->sheet_name);
        $sheet->setCellValue('A2', sprintf('Periode: %04d-%02d', $submission->tahun, $submission->bulan));

        foreach ($columns as $offset => $column) {
            $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($offset + 1).'4', $column->column_name, DataType::TYPE_STRING);
        }

        $columnPositions = $columns->mapWithKeys(fn ($column, $offset) => [$column->getKey() => $offset + 1])->all();
        $widths = $columns->map(fn ($column) => min(40, max(12, mb_strlen($column->column_name) + 2)))->all();
        $excelRow = 5;
        $currentRowId = null;

        $cells = DB::table('monthly_rows as rows')
            ->join('monthly_cells as cells', 'cells.monthly_row_id', '=', 'rows.id')
            ->join('monthly_template_columns as columns', 'columns.id', '=', 'cells.monthly_template_column_id')
            ->where('rows.monthly_submission_id', $submission->getKey())
            ->where('rows.monthly_template_sheet_id', $templateSheet->getKey())
            ->orderBy('rows.row_number')
            ->orderBy('columns.column_index')
            ->select('rows.id as row_id', 'cells.monthly_template_column_id as column_id', 'cells.cell_value')
            ->cursor();

        foreach ($cells as $cell) {
            if ($currentRowId !== null && $currentRowId !== $cell->row_id) {
                $excelRow++;
            }
            $currentRowId = $cell->row_id;
            $columnNumber = $columnPositions[$cell->column_id] ?? null;
            if (! $columnNumber) {
                continue;
            }

            $value = $cell->cell_value ?? '';
            $sheet->setCellValueExplicit([$columnNumber, $excelRow], $value, DataType::TYPE_STRING);
            $widths[$columnNumber - 1] = min(40, max($widths[$columnNumber - 1], mb_strlen($value) + 2));
        }

        $lastDataRow = max(4, $excelRow);
        $sheet->getStyle("A1:{$lastColumn}1")->getFont()->setName('Arial')->setSize(14)->setBold(true)->getColor()->setARGB('FF233B50');
        $sheet->getStyle("A2:{$lastColumn}2")->getFont()->setName('Arial')->setSize(10)->setItalic(true)->getColor()->setARGB('FF475569');
        $headerStyle = $sheet->getStyle("A4:{$lastColumn}4");
        $headerStyle->getFont()->setName('Arial')->setSize(10)->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $headerStyle->getFill()->setFillType('solid')->getStartColor()->setARGB('FF0B5363');
        $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $headerStyle->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');
        if ($lastDataRow >= 5) {
            $sheet->getStyle("A5:{$lastColumn}{$lastDataRow}")->getFont()->setName('Arial')->setSize(10);
            $sheet->getStyle("A5:{$lastColumn}{$lastDataRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }
        $sheet->getRowDimension(4)->setRowHeight(28);

        foreach ($widths as $offset => $width) {
            $sheet->getColumnDimensionByColumn($offset + 1)->setWidth($width);
        }

        $sheet->freezePane('A5');
        $sheet->setAutoFilter("A4:{$lastColumn}{$lastDataRow}");
        $sheet->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.25)->setRight(0.25)->setBottom(0.25)->setLeft(0.25);
        $sheet->setSelectedCell('A1');

        $path = tempnam(sys_get_temp_dir(), 'pradata-monthly-').'.xlsx';
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        $filename = sprintf(
            'PRADATA-MQ-Bulanan-%s-%04d-%02d-%s.xlsx',
            $submission->satker->kode,
            $submission->tahun,
            $submission->bulan,
            preg_replace('/[^A-Za-z0-9_-]+/', '-', $templateSheet->sheet_name),
        );

        return compact('path', 'filename');
    }

    private function safeSheetName(string $name): string
    {
        $name = preg_replace('~[\\\\/?*\[\]:]~', '-', $name) ?: 'Data';

        return mb_substr($name, 0, 31);
    }
}
