<?php

namespace Tests\Feature;

use App\Services\QuarterlyDataReadFilter;
use App\Services\SpreadsheetWorkbookLoader;
use DomainException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Tests\TestCase;

class SpreadsheetWorkbookLoaderTest extends TestCase
{
    private ?string $path = null;

    protected function tearDown(): void
    {
        if (is_string($this->path) && is_file($this->path)) {
            @unlink($this->path);
        }

        parent::tearDown();
    }

    public function test_workbook_is_read_with_the_default_limit(): void
    {
        $workbook = app(SpreadsheetWorkbookLoader::class)->load($this->workbookPath());

        $this->assertSame('MASYARAKAT_DILATIH', $workbook->getActiveSheet()->getTitle());
        $this->assertSame('Budi', $workbook->getActiveSheet()->getCell('A1')->getFormattedValue());

        $workbook->disconnectWorksheets();
    }

    public function test_zip_member_over_the_limit_becomes_a_readable_message(): void
    {
        config(['import.max_member_bytes' => 512]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('melebihi batas baca');

        app(SpreadsheetWorkbookLoader::class)->load($this->workbookPath());
    }

    public function test_read_filter_is_applied_to_the_workbook(): void
    {
        $workbook = app(SpreadsheetWorkbookLoader::class)->load(
            $this->workbookPath(),
            new QuarterlyDataReadFilter(2),
        );

        $sheet = $workbook->getActiveSheet();

        $this->assertSame('Budi', $sheet->getCell('A1')->getFormattedValue());
        $this->assertSame('3201010101010001', $sheet->getCell('B1')->getFormattedValue());
        $this->assertSame('', (string) $sheet->getCell('C1')->getFormattedValue());

        $workbook->disconnectWorksheets();
    }

    public function test_missing_file_is_reported_as_a_runtime_error(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('tidak ditemukan pada penyimpanan lokal');

        app(SpreadsheetWorkbookLoader::class)->load(storage_path('app/private/berkas-tidak-ada.xlsx'));
    }

    private function workbookPath(): string
    {
        if (is_string($this->path) && is_file($this->path)) {
            return $this->path;
        }

        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('MASYARAKAT_DILATIH');
        $sheet->setCellValue('A1', 'Budi');
        $sheet->setCellValue('B1', '3201010101010001');
        $sheet->setCellValue('C1', 'KOTA BANDUNG');

        $temporaryPath = tempnam(sys_get_temp_dir(), 'loader-test-');
        $path = $temporaryPath.'.xlsx';
        @unlink($temporaryPath);

        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        return $this->path = $path;
    }
}
