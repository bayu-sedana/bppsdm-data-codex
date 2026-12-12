<?php

namespace Tests\Unit;

use App\Models\QuarterlyImportRow;
use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Models\QuarterlyTemplateReference;
use App\Models\Satker;
use App\Services\QuarterlyDataReadFilter;
use App\Services\QuarterlyTemplateParser;
use App\Services\QuarterlyWorkingFileExportService;
use App\Support\QuarterlyImportLayout;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QuarterlyWorkingFileExportServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public static function datasets(): array
    {
        return [
            ['KELOMPOK_DISULUH', 'kelamin_ketua_kelompok', 'alamat_desa', 'alamat_kecamatan', 'kab_kota'],
            ['MASYARAKAT_DILATIH', 'jenis_kelamin', null, null, 'kab_kota'],
            ['PESERTA_DIDIK', 'hubungan_pemilik_kusuka_dengan_peserta_didik', 'desa_kel', 'kecamatan', 'kota_kab'],
        ];
    }

    #[DataProvider('datasets')]
    public function test_dropdowns_use_hidden_named_ranges_and_preserve_raw_rows(
        string $dataset, string $category, ?string $village, ?string $district, string $city,
    ): void {
        $values = ['Pilihan & <kategori> "A", B', str_repeat('Referensi panjang ', 20), '001', '=1+1'];
        $references = [$category => $values, 'provinsi' => ['JAWA BARAT'], $city => ['KOTA BANDUNG']];
        foreach (array_filter([$village, $district]) as $manual) {
            $references[$manual] = ['MANUAL'];
        }

        $start = QuarterlyImportLayout::dataStart($dataset);
        $nik = QuarterlyImportLayout::dataset($dataset)['nik'];
        $rows = [
            ['row_number' => $start, 'payload' => [$category => $values[0], $nik => '0012345678901234']],
            ['row_number' => $start + 2, 'payload' => [$category => 'Nilai salah'], 'gagal_import' => 'Perbaiki kategori'],
        ];
        $result = (new QuarterlyWorkingFileExportService)->generate($this->submission($dataset, $references, $rows));

        try {
            $workbook = IOFactory::load($result['path']);
            $sheet = $workbook->getActiveSheet();
            $source = $workbook->getSheetByName('Referensi');
            $this->assertSame(Worksheet::SHEETSTATE_HIDDEN, $source->getSheetState());
            $this->assertSame($dataset, $sheet->getTitle());
            $this->assertCount(1, array_filter($workbook->getAllSheets(), fn ($s) => $s->getSheetState() === Worksheet::SHEETSTATE_VISIBLE));
            $this->assertSame(2, $result['rows']);

            $columns = QuarterlyTemplateParser::STANDARD_COLUMNS[$dataset];
            foreach ([$category, 'provinsi', $city] as $column) {
                $index = array_search($column, $columns, true) + 1;
                $letter = Coordinate::stringFromColumnIndex($index);
                foreach ([$start, $start + 2, 100000] as $row) {
                    $validation = $sheet->getDataValidation($letter.$row);
                    $this->assertSame('list', $validation->getType());
                    $this->assertSame('stop', $validation->getErrorStyle());
                    $this->assertTrue($validation->getShowDropDown());
                    $this->assertTrue($validation->getShowErrorMessage());
                    $this->assertTrue($validation->getShowInputMessage());
                    $this->assertFalse($validation->getAllowBlank());
                    $this->assertSame('ref_col_'.$index, $validation->getFormula1());
                    $this->assertLessThanOrEqual(32, mb_strlen($validation->getPromptTitle()));
                }
                $range = $workbook->getNamedRange('ref_col_'.$index);
                $this->assertSame($source, $range->getWorksheet());
                $this->assertSame("'Referensi'!$".$letter.'$1:$'.$letter.'$'.count($references[$column]), $range->getRange());
                foreach ($references[$column] as $offset => $value) {
                    $cell = $source->getCell($letter.($offset + 1));
                    $this->assertSame($value, (string) $cell->getValue());
                    $this->assertSame(DataType::TYPE_INLINE, $cell->getDataType());
                }
            }

            foreach (array_filter([$village, $district]) as $column) {
                $letter = Coordinate::stringFromColumnIndex(array_search($column, $columns, true) + 1);
                $this->assertFalse($sheet->dataValidationExists($letter.$start));
            }
            $letter = Coordinate::stringFromColumnIndex(array_search($nik, $columns, true) + 1);
            $this->assertSame('0012345678901234', (string) $sheet->getCell($letter.$start)->getValue());
            $this->assertSame(DataType::TYPE_INLINE, $sheet->getCell($letter.$start)->getDataType());
            $failureLetter = Coordinate::stringFromColumnIndex(count($columns) + 1);
            $this->assertSame('gagal_import', (string) $sheet->getCell($failureLetter.'4')->getValue());
            $this->assertNull($sheet->getCell($failureLetter.$start)->getValue());
            $this->assertSame('Perbaiki kategori', (string) $sheet->getCell($failureLetter.($start + 2))->getValue());
            $workbook->disconnectWorksheets();
        } finally {
            unlink($result['path']);
        }
    }

    public function test_dropdown_extends_to_the_last_original_row_beyond_the_default_limit(): void
    {
        $submission = $this->submission('KELOMPOK_DISULUH', ['kelas_kelompok' => ['Pemula']], [
            ['row_number' => 100005, 'payload' => ['kelas_kelompok' => 'Salah']],
        ]);
        $result = (new QuarterlyWorkingFileExportService)->generate($submission);

        try {
            $workbook = IOFactory::load($result['path']);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame('J7:J100005', $sheet->getDataValidation('J100005')->getSqref());
            $this->assertSame('A4:Y100005', $sheet->getAutoFilter()->getRange());
            $workbook->disconnectWorksheets();
        } finally {
            unlink($result['path']);
        }
    }

    public static function missingReferences(): array
    {
        return [[true], [false]];
    }

    #[DataProvider('missingReferences')]
    public function test_working_file_without_references_has_no_dropdowns(bool $missingTemplate): void
    {
        $submission = $this->submission('KELOMPOK_DISULUH', [], [
            ['row_number' => 7, 'payload' => ['nama_kelompok' => 'Kelompok Uji']],
        ]);
        if ($missingTemplate) {
            $submission->setRelation('template', null);
        }
        $result = (new QuarterlyWorkingFileExportService)->generate($submission);

        try {
            $workbook = IOFactory::load($result['path']);
            $this->assertSame([], $workbook->getActiveSheet()->getDataValidationCollection());
            $this->assertSame('Kelompok Uji', (string) $workbook->getActiveSheet()->getCell('F7')->getValue());
            $workbook->disconnectWorksheets();
        } finally {
            unlink($result['path']);
        }
    }

    public function test_corrected_workbook_retains_dropdowns_and_can_be_read_with_the_import_filter(): void
    {
        $submission = $this->submission('KELOMPOK_DISULUH', ['kelamin_ketua_kelompok' => ['Laki-Laki', 'Perempuan']], [
            ['row_number' => 7, 'payload' => ['kelamin_ketua_kelompok' => 'Entah']],
        ]);
        $result = (new QuarterlyWorkingFileExportService)->generate($submission);

        try {
            $workbook = IOFactory::load($result['path']);
            $workbook->getActiveSheet()->setCellValueExplicit('I7', 'Perempuan', DataType::TYPE_STRING);
            (new Xlsx($workbook))->save($result['path']);
            $workbook->disconnectWorksheets();

            $reader = IOFactory::createReaderForFile($result['path']);
            $reader->setReadFilter(new QuarterlyDataReadFilter(24));
            $workbook = $reader->load($result['path']);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame('Perempuan', $sheet->getCell('I7')->getFormattedValue());
            $this->assertSame('ref_col_9', $sheet->getDataValidation('I7')->getFormula1());
            $this->assertSame(Worksheet::SHEETSTATE_HIDDEN, $workbook->getSheetByName('Referensi')->getSheetState());
            $this->assertSame('Perempuan', $workbook->getNamedRange('ref_col_9')->getWorksheet()->getCell('I2')->getFormattedValue());
            $this->assertSame(7, $sheet->getHighestDataRow());
            $workbook->disconnectWorksheets();
        } finally {
            unlink($result['path']);
        }
    }

    private function submission(string $dataset, array $references, array $rows): QuarterlySubmission
    {
        $referenceModels = [];
        foreach ($references as $column => $values) {
            foreach ($values as $value) {
                $referenceModels[] = new QuarterlyTemplateReference(['column_name' => $column, 'allowed_value' => $value]);
            }
        }
        $referenceRelation = Mockery::mock(HasMany::class);
        $referenceRelation->shouldReceive('orderBy')->with('id')->andReturnSelf();
        $referenceRelation->shouldReceive('get')->andReturn(new Collection($referenceModels));
        $template = Mockery::mock(QuarterlyTemplate::class)->makePartial();
        $template->shouldReceive('references')->andReturn($referenceRelation);

        $rowRelation = Mockery::mock(HasMany::class);
        $rowRelation->shouldReceive('select')->with(['row_number', 'payload', 'gagal_import'])->andReturnSelf();
        $rowRelation->shouldReceive('chunk')->with(1000, Mockery::type('callable'))->once()
            ->andReturnUsing(function ($size, $callback) use ($rows) {
                $callback(new Collection(array_map(fn ($row) => new QuarterlyImportRow($row), $rows)));

                return true;
            });
        $submission = Mockery::mock(QuarterlySubmission::class)->makePartial();
        $submission->fill(['nama_data' => $dataset, 'tahun' => 2026, 'triwulan' => 3]);
        $submission->setRelation('template', $template);
        $submission->setRelation('satker', new Satker(['kode' => 'PUSLUH']));
        $submission->shouldReceive('importRows')->andReturn($rowRelation);

        return $submission;
    }
}
