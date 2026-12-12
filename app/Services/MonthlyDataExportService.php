<?php

namespace App\Services;

use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplateSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MonthlyDataExportService
{
    public function __construct(private MonthlyDataPivotService $pivotService) {}

    /** @return array{path: string, filename: string} */
    public function generate(MonthlySubmission $submission, MonthlyTemplateSheet $templateSheet): array
    {
        $pivot = $this->pivotService->build($submission, $templateSheet);

        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle($this->safeSheetName($templateSheet->sheet_name));
        $sheet->setShowGridlines(false);

        $lastColumn = Coordinate::stringFromColumnIndex($pivot['column_count']);
        $sheet->setCellValueExplicit('A1', $templateSheet->title_row_1 ?: $templateSheet->sheet_name, DataType::TYPE_STRING);
        $sheet->setCellValue('A2', sprintf('Periode: %04d-%02d', $submission->tahun, $submission->bulan));

        $lastHeaderRow = 3 + $pivot['depth'];
        $firstDataRow = $lastHeaderRow + 1;
        $sheet->setCellValueExplicit('A4', $pivot['row_label'], DataType::TYPE_STRING);
        if ($pivot['depth'] > 1) {
            $sheet->mergeCells("A4:A{$lastHeaderRow}");
        }
        $widths = array_fill(0, $pivot['column_count'], 12);
        $widths[0] = min(40, max(12, mb_strlen($pivot['row_label']) + 2));
        foreach ($pivot['headers'] as $level => $headers) {
            $position = 2;
            $headerRow = 4 + $level;
            foreach ($headers as $header) {
                $sheet->setCellValueExplicit([$position, $headerRow], $header['label'], DataType::TYPE_STRING);
                if ($header['span'] > 1) {
                    $start = Coordinate::stringFromColumnIndex($position);
                    $end = Coordinate::stringFromColumnIndex($position + $header['span'] - 1);
                    $sheet->mergeCells("{$start}{$headerRow}:{$end}{$headerRow}");
                } else {
                    $widths[$position - 1] = min(40, max($widths[$position - 1], mb_strlen($header['label']) + 2));
                }
                $position += $header['span'];
            }
        }
        foreach ($pivot['rows'] as $offset => $row) {
            foreach ([$row['label'], ...$row['cells']] as $index => $value) {
                $sheet->setCellValueExplicit([$index + 1, $firstDataRow + $offset], $value, DataType::TYPE_STRING);
                $widths[$index] = min(40, max($widths[$index], mb_strlen($value) + 2));
            }
        }
        $lastDataRow = max($lastHeaderRow, $firstDataRow + count($pivot['rows']) - 1);
        $sheet->getStyle("A1:{$lastColumn}1")->getFont()->setName('Arial')->setSize(14)->setBold(true)->getColor()->setARGB('FF233B50');
        $sheet->getStyle("A2:{$lastColumn}2")->getFont()->setName('Arial')->setSize(10)->setItalic(true)->getColor()->setARGB('FF475569');
        $headerStyle = $sheet->getStyle("A4:{$lastColumn}{$lastHeaderRow}");
        $headerStyle->getFont()->setName('Arial')->setSize(10)->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $headerStyle->getFill()->setFillType('solid')->getStartColor()->setARGB('FF0B5363');
        $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $headerStyle->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');
        if ($lastDataRow >= $firstDataRow) {
            $sheet->getStyle("A{$firstDataRow}:{$lastColumn}{$lastDataRow}")->getFont()->setName('Arial')->setSize(10);
            $sheet->getStyle("A{$firstDataRow}:{$lastColumn}{$lastDataRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }
        for ($headerRow = 4; $headerRow <= $lastHeaderRow; $headerRow++) {
            $sheet->getRowDimension($headerRow)->setRowHeight(42);
        }

        foreach ($widths as $offset => $width) {
            $sheet->getColumnDimensionByColumn($offset + 1)->setWidth($width);
        }

        $sheet->freezePane("B{$firstDataRow}");
        if ($pivot['depth'] === 1) {
            $sheet->setAutoFilter("A4:{$lastColumn}{$lastDataRow}");
        }
        $sheet->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.25)->setRight(0.25)->setBottom(0.25)->setLeft(0.25);
        $sheet->setSelectedCell('A1');

        if ($pivot['duplicates']) {
            $notes = $workbook->createSheet();
            $notes->setTitle($sheet->getTitle() === 'Keterangan' ? 'Keterangan Duplikat' : 'Keterangan');
            $notes->fromArray([['Data duplikat'], ['Sel bertanda Duplikat memiliki lebih dari satu baris sumber.'], ['Baris pivot', 'Kategori kolom', 'Baris sumber']], null, 'A1');
            foreach ($pivot['duplicates'] as $offset => $duplicate) {
                foreach ([$duplicate['label'], $duplicate['categories'], implode(', ', $duplicate['source_rows'])] as $index => $value) {
                    $notes->setCellValueExplicit([$index + 1, $offset + 4], $value, DataType::TYPE_STRING);
                }
            }
            foreach (['A', 'B', 'C'] as $column) {
                $notes->getColumnDimension($column)->setWidth(40);
            }
            $notes->getStyle('A1:C'.(count($pivot['duplicates']) + 3))->getAlignment()->setWrapText(true);
            $notes->freezePane('A4');
        }
        $workbook->setActiveSheetIndex(0);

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
