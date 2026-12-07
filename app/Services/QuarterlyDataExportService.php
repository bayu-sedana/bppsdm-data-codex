<?php

namespace App\Services;

use App\Models\QuarterlySubmission;
use Illuminate\Support\Str;
use RuntimeException;
use XMLWriter;
use ZipArchive;

class QuarterlyDataExportService
{
    private const CHUNK_SIZE = 1000;

    public function __construct(private readonly QuarterlyDataService $dataService) {}

    /** @return array{path: string, filename: string, rows: int} */
    public function generate(QuarterlySubmission $submission, ?string $kusukaStatus = null): array
    {
        $columns = $this->dataService->columns($submission);
        $workingDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pradata-quarterly-'.Str::uuid();
        if (! mkdir($workingDirectory, 0700, true) && ! is_dir($workingDirectory)) {
            throw new RuntimeException('Direktori sementara export tidak dapat dibuat.');
        }

        $sheetPath = $workingDirectory.DIRECTORY_SEPARATOR.'sheet1.xml';
        $path = tempnam(sys_get_temp_dir(), 'pradata-quarterly-');
        if ($path === false) {
            throw new RuntimeException('File export sementara tidak dapat dibuat.');
        }

        try {
            $rowCount = $this->writeWorksheet($sheetPath, $submission, $columns, $kusukaStatus);
            $this->packageWorkbook($path, $sheetPath, $submission->nama_data);
        } finally {
            @unlink($sheetPath);
            @rmdir($workingDirectory);
        }

        $statusSuffix = $kusukaStatus ? '-'.$kusukaStatus : '';
        $filename = sprintf(
            'PRADATA-MQ-Triwulanan-%s-%04d-TW%d-%s%s.xlsx',
            $submission->satker->kode,
            $submission->tahun,
            $submission->triwulan,
            $submission->nama_data,
            $statusSuffix,
        );

        return ['path' => $path, 'filename' => $filename, 'rows' => $rowCount];
    }

    /**
     * @param  array<int, array{key: string, label: string, group: string}>  $columns
     */
    private function writeWorksheet(
        string $path,
        QuarterlySubmission $submission,
        array $columns,
        ?string $kusukaStatus,
    ): int {
        $xml = new XMLWriter;
        if (! $xml->openUri($path)) {
            throw new RuntimeException('File worksheet sementara tidak dapat ditulis.');
        }

        $xml->startDocument('1.0', 'UTF-8', 'yes');
        $xml->startElement('worksheet');
        $xml->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xml->startElement('sheetViews');
        $xml->startElement('sheetView');
        $xml->writeAttribute('workbookViewId', '0');
        $xml->writeAttribute('showGridLines', '0');
        $xml->startElement('pane');
        $xml->writeAttribute('ySplit', '4');
        $xml->writeAttribute('topLeftCell', 'A5');
        $xml->writeAttribute('activePane', 'bottomLeft');
        $xml->writeAttribute('state', 'frozen');
        $xml->endElement();
        $xml->endElement();
        $xml->endElement();
        $xml->startElement('cols');
        foreach ($columns as $offset => $column) {
            $xml->startElement('col');
            $xml->writeAttribute('min', (string) ($offset + 1));
            $xml->writeAttribute('max', (string) ($offset + 1));
            $xml->writeAttribute('width', (string) $this->columnWidth($column['key']));
            $xml->writeAttribute('customWidth', '1');
            $xml->endElement();
        }
        $xml->endElement();
        $xml->startElement('sheetData');

        $this->writeRow($xml, 1, [['value' => Str::of($submission->nama_data)->lower()->headline(), 'style' => 1]]);
        $this->writeRow($xml, 2, [[
            'value' => sprintf('%s, Tahun %04d Triwulan %d', $submission->satker->kode, $submission->tahun, $submission->triwulan),
            'style' => 2,
        ]]);
        $this->writeRow($xml, 4, array_map(fn (array $column): array => [
            'value' => $column['label'],
            'style' => $column['group'] === 'kusuka' ? 4 : 3,
        ], $columns));

        $excelRow = 5;
        $this->dataService->query($submission, $kusukaStatus)
            ->chunkById(self::CHUNK_SIZE, function ($rows) use (&$excelRow, $xml, $columns): void {
                foreach ($rows as $row) {
                    $cells = [];
                    foreach ($columns as $column) {
                        $cells[] = ['value' => $row->{$column['key']} ?? '', 'style' => 0];
                    }
                    $this->writeRow($xml, $excelRow++, $cells);
                }
            }, 'data.id', '_row_id');

        $xml->endElement();
        $lastColumn = $this->columnName(count($columns));
        $lastRow = max(4, $excelRow - 1);
        $xml->startElement('autoFilter');
        $xml->writeAttribute('ref', "A4:{$lastColumn}{$lastRow}");
        $xml->endElement();
        $xml->startElement('pageMargins');
        foreach (['left', 'right', 'top', 'bottom'] as $side) {
            $xml->writeAttribute($side, '0.25');
        }
        $xml->writeAttribute('header', '0.3');
        $xml->writeAttribute('footer', '0.3');
        $xml->endElement();
        $xml->startElement('pageSetup');
        $xml->writeAttribute('orientation', 'landscape');
        $xml->writeAttribute('fitToWidth', '1');
        $xml->writeAttribute('fitToHeight', '0');
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();
        $xml->flush();

        return $excelRow - 5;
    }

    /** @param array<int, array{value: mixed, style: int}> $cells */
    private function writeRow(XMLWriter $xml, int $rowNumber, array $cells): void
    {
        $xml->startElement('row');
        $xml->writeAttribute('r', (string) $rowNumber);
        if ($rowNumber === 4) {
            $xml->writeAttribute('ht', '28');
            $xml->writeAttribute('customHeight', '1');
        }

        foreach ($cells as $offset => $cell) {
            $value = $this->clean((string) ($cell['value'] ?? ''));
            if ($value === '' && $rowNumber >= 5) {
                continue;
            }

            $xml->startElement('c');
            $xml->writeAttribute('r', $this->columnName($offset + 1).$rowNumber);
            $xml->writeAttribute('t', 'inlineStr');
            if ($cell['style'] > 0) {
                $xml->writeAttribute('s', (string) $cell['style']);
            }
            $xml->startElement('is');
            $xml->startElement('t');
            $xml->writeAttribute('xml:space', 'preserve');
            $xml->text($value);
            $xml->endElement();
            $xml->endElement();
            $xml->endElement();
        }
        $xml->endElement();
    }

    private function packageWorkbook(string $path, string $sheetPath, string $sheetName): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('File XLSX export tidak dapat dibuat.');
        }

        $safeSheetName = mb_substr(preg_replace('~[\\\\/?*\[\]:]~', '-', $sheetName) ?: 'Data', 0, 31);
        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rootRelationships());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($safeSheetName));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationships());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFile($sheetPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(string $sheetName): string
    {
        $name = htmlspecialchars($sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<bookViews><workbookView activeTab="0"/></bookViews>'
            .'<sheets><sheet name="'.$name.'" sheetId="1" r:id="rId1"/></sheets>'
            .'<calcPr calcMode="autoNoTable" iterate="1" iterateCount="100" iterateDelta="0.001"/>'
            .'</workbook>';
    }

    private function workbookRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="4">'
            .'<font><sz val="10"/><name val="Arial"/></font>'
            .'<font><b/><color rgb="FF233B50"/><sz val="14"/><name val="Arial"/></font>'
            .'<font><i/><color rgb="FF475569"/><sz val="10"/><name val="Arial"/></font>'
            .'<font><b/><color rgb="FFFFFFFF"/><sz val="10"/><name val="Arial"/></font>'
            .'</fonts>'
            .'<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF0B5363"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF233B50"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border/><border><bottom style="thin"><color rgb="FFCBD5E1"/></bottom></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="5">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    private function columnWidth(string $key): int
    {
        return str_contains($key, 'nik') || str_contains($key, 'telepon') ? 20 : (str_contains($key, 'link') ? 35 : 18);
    }

    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)).$name;
            $number = intdiv($number, 26);
        }

        return $name;
    }

    private function clean(string $value): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';
    }
}
