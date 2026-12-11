<?php

namespace App\Services;

use App\Models\QuarterlySubmission;
use App\Support\QuarterlyImportLayout;
use Illuminate\Support\Str;
use RuntimeException;
use XMLWriter;
use ZipArchive;

/**
 * Membuat berkas kerja Excel berisi seluruh baris yang diperiksa beserta kolom
 * gagal_import. Berkas ini dapat diperbaiki lalu diunggah kembali.
 *
 * Penulisan memakai XMLWriter dan ZipArchive agar memori tetap datar untuk
 * puluhan ribu baris, mengikuti pola QuarterlyDataExportService.
 */
class QuarterlyWorkingFileExportService
{
    private const CHUNK_SIZE = 1000;

    /** @return array{path: string, filename: string, rows: int} */
    public function generate(QuarterlySubmission $submission): array
    {
        $columns = QuarterlyTemplateParser::STANDARD_COLUMNS[$submission->nama_data] ?? [];
        if ($columns === []) {
            throw new RuntimeException("Dataset {$submission->nama_data} belum memiliki kolom baku.");
        }

        $workingDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pradata-working-'.Str::uuid();
        if (! mkdir($workingDirectory, 0700, true) && ! is_dir($workingDirectory)) {
            throw new RuntimeException('Direktori sementara berkas kerja tidak dapat dibuat.');
        }

        $sheetPath = $workingDirectory.DIRECTORY_SEPARATOR.'sheet1.xml';
        $path = tempnam(sys_get_temp_dir(), 'pradata-working-');
        if ($path === false) {
            throw new RuntimeException('File berkas kerja sementara tidak dapat dibuat.');
        }

        try {
            $rowCount = $this->writeWorksheet($sheetPath, $submission, $columns);
            $this->packageWorkbook($path, $sheetPath, $submission->nama_data);
        } finally {
            @unlink($sheetPath);
            @rmdir($workingDirectory);
        }

        $filename = sprintf(
            'PRADATA-MQ-KERJA-%s-%s-%04d-TW%d.xlsx',
            $submission->satker->kode,
            $submission->nama_data,
            $submission->tahun,
            $submission->triwulan,
        );

        return ['path' => $path, 'filename' => $filename, 'rows' => $rowCount];
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function writeWorksheet(string $path, QuarterlySubmission $submission, array $columns): int
    {
        $numberRow = QuarterlyImportLayout::numberRow($submission->nama_data);
        $dataStart = QuarterlyImportLayout::dataStart($submission->nama_data);
        $totalColumns = count($columns) + 1;

        $xml = new XMLWriter;
        if (! $xml->openUri($path)) {
            throw new RuntimeException('File worksheet berkas kerja tidak dapat ditulis.');
        }

        $xml->startDocument('1.0', 'UTF-8', 'yes');
        $xml->startElement('worksheet');
        $xml->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        $xml->startElement('sheetViews');
        $xml->startElement('sheetView');
        $xml->writeAttribute('workbookViewId', '0');
        $xml->startElement('pane');
        $xml->writeAttribute('ySplit', (string) $numberRow);
        $xml->writeAttribute('topLeftCell', 'A'.($numberRow + 1));
        $xml->writeAttribute('activePane', 'bottomLeft');
        $xml->writeAttribute('state', 'frozen');
        $xml->endElement();
        $xml->endElement();
        $xml->endElement();

        $xml->startElement('cols');
        foreach ([...$columns, QuarterlyImportLayout::GAGAL_COLUMN] as $offset => $column) {
            $xml->startElement('col');
            $xml->writeAttribute('min', (string) ($offset + 1));
            $xml->writeAttribute('max', (string) ($offset + 1));
            $xml->writeAttribute('width', (string) $this->columnWidth($column));
            $xml->writeAttribute('customWidth', '1');
            $xml->endElement();
        }
        $xml->endElement();

        $xml->startElement('sheetData');

        $this->writeRow($xml, 1, [[
            'value' => Str::of($submission->nama_data)->lower()->headline().' - berkas kerja',
            'style' => 1,
        ]]);
        $this->writeRow($xml, 2, [[
            'value' => sprintf(
                'Periode: Triwulan %d Tahun %04d. Perbaiki baris yang kolom %s-nya terisi, lalu unggah kembali berkas ini.',
                $submission->triwulan,
                $submission->tahun,
                QuarterlyImportLayout::GAGAL_COLUMN,
            ),
            'style' => 2,
        ]]);
        $this->writeRow($xml, 4, [
            ...array_map(fn (string $column): array => ['value' => $column, 'style' => 3], $columns),
            ['value' => QuarterlyImportLayout::GAGAL_COLUMN, 'style' => 5],
        ]);

        // Baris nomor kolom wajib berisi 1..N agar lolos pemeriksaan importer.
        $this->writeRow($xml, $numberRow, array_map(
            fn (int $offset): array => ['value' => (string) ($offset + 1), 'style' => 0],
            range(0, count($columns) - 1),
        ));

        $written = 0;
        $submission->importRows()
            ->select(['row_number', 'payload', 'gagal_import'])
            ->chunk(self::CHUNK_SIZE, function ($rows) use (&$written, $xml, $columns): void {
                foreach ($rows as $row) {
                    $payload = $row->payload ?? [];
                    $cells = [];
                    foreach ($columns as $column) {
                        $cells[] = ['value' => (string) ($payload[$column] ?? ''), 'style' => 0];
                    }
                    $cells[] = ['value' => (string) ($row->gagal_import ?? ''), 'style' => 4];

                    $this->writeRow($xml, (int) $row->row_number, $cells);
                    $written++;
                }
            });

        $xml->endElement();

        $lastColumn = $this->columnName($totalColumns);
        $lastRow = max($dataStart, $written + $dataStart);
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

        return $written;
    }

    /**
     * Baris nomor kolom wajib berisi 1..N agar lolos pemeriksaan importer.
     * Ditulis sebelum data agar urutan baris XML tetap menaik.
     */
    private function writeRow(XMLWriter $xml, int $rowNumber, array $cells): void
    {
        $xml->startElement('row');
        $xml->writeAttribute('r', (string) $rowNumber);

        foreach ($cells as $offset => $cell) {
            $value = $this->clean((string) ($cell['value'] ?? ''));
            if ($value === '' && $rowNumber > 4) {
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
            throw new RuntimeException('File XLSX berkas kerja tidak dapat dibuat.');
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
            .'<fonts count="5">'
            .'<font><sz val="10"/><name val="Arial"/></font>'
            .'<font><b/><color rgb="FF233B50"/><sz val="14"/><name val="Arial"/></font>'
            .'<font><i/><color rgb="FF475569"/><sz val="10"/><name val="Arial"/></font>'
            .'<font><b/><color rgb="FFFFFFFF"/><sz val="10"/><name val="Arial"/></font>'
            .'<font><b/><color rgb="FF991B1B"/><sz val="10"/><name val="Arial"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF0B5363"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF991B1B"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2"><border/><border><bottom style="thin"><color rgb="FFCBD5E1"/></bottom></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="6">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    private function columnWidth(string $column): int
    {
        if ($column === QuarterlyImportLayout::GAGAL_COLUMN) {
            return 70;
        }

        if (str_contains($column, 'nik')) {
            return 20;
        }

        return str_contains($column, 'link') ? 35 : 18;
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
