<?php

namespace Tests\Feature;

use App\Models\MonthlyTemplate;
use App\Models\Satker;
use App\Models\User;
use App\Services\MonthlyTemplateGenerator;
use App\Services\MonthlyTemplateImporter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MonthlyTemplateDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_generator_sets_period_source_values_and_dropdown_validation(): void
    {
        Storage::fake('local');
        [$template, $sourcePath] = $this->importTemplate();
        $province = $template->sheets()->firstOrFail()->columns()->where('column_name', 'Provinsi')->firstOrFail();
        $province->references()->delete();
        $province->references()->createMany([
            ['allowed_value' => 'JAWA BARAT'],
            ['allowed_value' => 'BALI'],
        ]);

        $outputPath = app(MonthlyTemplateGenerator::class)->generate($template->fresh(), 2026, 10);

        try {
            $workbook = IOFactory::load($outputPath);
            $sheet = $workbook->getSheetByName('DATA_01');
            $this->assertSame('Periode: 2026-10', $sheet->getCell('A2')->getValue());
            $this->assertSame('JAWA BARAT', $sheet->getCell('D5')->getValue());
            $this->assertSame('BALI', $sheet->getCell('D6')->getValue());
            $this->assertSame('$D$5:$D$6', $sheet->getDataValidation('A5')->getFormula1());
            $this->assertSame('list', $sheet->getDataValidation('A5')->getType());
            $workbook->disconnectWorksheets();
        } finally {
            @unlink($outputPath);
            @unlink($sourcePath);
        }
    }

    public function test_pusat_can_download_only_during_active_window(): void
    {
        Storage::fake('local');
        [$template, $sourcePath] = $this->importTemplate();
        $user = User::factory()->create([
            'role' => 'pusat',
            'satker_id' => $template->satker_id,
            'is_active' => true,
        ]);

        try {
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-10 09:00:00', config('app.timezone')));
            $this->actingAs($user)->get(route('pusat.monthly-template.download'))
                ->assertOk()
                ->assertDownload('PRADATA-MQ-PUSLUH-2026-10.xlsx');

            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-20 09:00:00', config('app.timezone')));
            $this->actingAs($user)->get(route('pusat.monthly-template.download'))->assertForbidden();
        } finally {
            CarbonImmutable::setTestNow();
            @unlink($sourcePath);
        }
    }

    /** @return array{MonthlyTemplate, string} */
    private function importTemplate(): array
    {
        $satker = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $path = $this->makeWorkbook();
        $template = app(MonthlyTemplateImporter::class)->import($satker, $admin, $path, 'template.xlsx');

        return [$template, $path];
    }

    private function makeWorkbook(): string
    {
        $workbook = new Spreadsheet;
        $contents = $workbook->getActiveSheet();
        $contents->setTitle('Daftar Isi');
        $contents->setCellValue('A1', 'Daftar Isi');

        $data = new Worksheet($workbook, 'DATA_01');
        $workbook->addSheet($data);
        $data->setCellValue('A1', 'Jumlah menurut provinsi');
        $data->setCellValue('A2', 'Periode: 2025-01');
        $data->setCellValue('A4', 'Provinsi');
        $data->setCellValue('B4', 'Jumlah');
        $data->setCellValue('D4', 'Provinsi');
        $data->setCellValue('D5', 'ACEH');

        $meta = new Worksheet($workbook, '__META');
        $meta->setSheetState(Worksheet::SHEETSTATE_VERYHIDDEN);
        $meta->setCellValue('A2', 'source_code');
        $meta->setCellValue('B2', 'PUSLUH');
        $workbook->addSheet($meta);

        $path = tempnam(sys_get_temp_dir(), 'monthly-download-').'.xlsx';
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        return $path;
    }
}
