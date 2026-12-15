<?php

namespace Tests\Feature;

use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplate;
use App\Models\Satker;
use App\Models\User;
use App\Services\MonthlyTemplateGenerator;
use App\Services\MonthlyTemplateImporter;
use App\Services\MonthlyUploadWindowService;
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
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-15 23:59:59', config('app.timezone')));
            $this->actingAs($user)->get(route('pusat.monthly-template.download', [
                'satker_id' => 999999, 'tahun' => 2025, 'bulan' => 1,
            ]))
                ->assertOk()
                ->assertDownload('PRADATA-MQ-PUSLUH-2026-10.xlsx');

            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-18 23:59:59', config('app.timezone')));
            $this->get(route('pusat.monthly-template.download'))->assertForbidden();
            $window = app(MonthlyUploadWindowService::class);
            $window->extend($window->period(2026, 10), $template->uploader);
            $this->get(route('pusat.monthly-template.download'))->assertDownload('PRADATA-MQ-PUSLUH-2026-10.xlsx');

            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-19 00:00:00', config('app.timezone')));
            $this->get(route('pusat.monthly-template.download'))->assertForbidden();
        } finally {
            CarbonImmutable::setTestNow();
            @unlink($sourcePath);
        }
    }

    public function test_admin_download_uses_the_selected_period_and_its_immediate_predecessor(): void
    {
        Storage::fake('local');
        [$template, $sourcePath] = $this->importTemplate();
        $target = ['satker_id' => $template->satker_id, 'tahun' => 2027, 'bulan' => 1];
        $index = route('admin.monthly-template.index', $target);
        $prefilled = route('admin.monthly-template.download', $target + ['isi' => 'data_sebelumnya']);
        $paths = [$sourcePath];

        try {
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-12-20 09:00:00', config('app.timezone')));
            $this->actingAs($template->uploader)->get($index)
                ->assertSeeText('Unduh template kosong')->assertDontSeeText('Unduh data bulan lalu');
            $this->get($prefilled)->assertNotFound();

            $previous = MonthlySubmission::query()->create([
                'satker_id' => $template->satker_id,
                'monthly_template_id' => $template->id,
                'tahun' => 2026,
                'bulan' => 12,
                'status' => 'success',
                'uploaded_by' => $template->uploaded_by,
            ]);
            $definition = $template->sheets()->firstOrFail();
            $previous->rows()->create([
                'monthly_template_sheet_id' => $definition->id,
                'row_number' => 5,
            ])->cells()->create([
                'monthly_template_column_id' => $definition->columns[0]->id,
                'cell_value' => 'ACEH',
            ]);

            $this->get($index)->assertSeeText('Unduh data bulan lalu')->assertDontSeeText('12/2026');
            $downloads = [
                [$prefilled, 'PRADATA-MQ-PUSLUH-2027-01-DATA-SEBELUMNYA.xlsx', 'ACEH'],
                [route('admin.monthly-template.download', $target), 'PRADATA-MQ-PUSLUH-2027-01.xlsx', null],
            ];
            foreach ($downloads as [$url, $filename, $expectedValue]) {
                $response = $this->get($url)->assertDownload($filename);
                $paths[] = $response->baseResponse->getFile()->getPathname();
                $workbook = IOFactory::load(end($paths));
                $sheet = $workbook->getSheetByName('DATA_01');
                $this->assertSame('Periode: 2027-01', $sheet->getCell('A2')->getValue());
                $this->assertSame($expectedValue, $sheet->getCell('A5')->getValue());
                $workbook->disconnectWorksheets();
            }

            app(MonthlyTemplateImporter::class)->import($template->satker, $template->uploader, $sourcePath, 'updated.xlsx');
            $this->get($index)->assertSeeText('Unduh template kosong')->assertDontSeeText('Unduh data bulan lalu');
            $this->get($prefilled)->assertNotFound();
        } finally {
            CarbonImmutable::setTestNow();
            foreach ($paths as $path) {
                @unlink($path);
            }
        }
    }

    public function test_combined_page_shows_download_upload_and_processing_history(): void
    {
        Storage::fake('local');
        [$template, $sourcePath] = $this->importTemplate();
        $user = User::factory()->create([
            'role' => 'pusat',
            'satker_id' => $template->satker_id,
            'is_active' => true,
        ]);
        MonthlySubmission::query()->create([
            'satker_id' => $template->satker_id,
            'monthly_template_id' => $template->id,
            'tahun' => 2026,
            'bulan' => 10,
            'status' => 'processing',
            'total_rows' => 20,
            'processed_rows' => 5,
            'uploaded_by' => $user->id,
        ]);
        MonthlySubmission::query()->create([
            'satker_id' => $template->satker_id,
            'monthly_template_id' => $template->id,
            'tahun' => 2026,
            'bulan' => 9,
            'status' => 'failed',
            'error_message' => 'Header file tidak sesuai.',
            'total_rows' => 10,
            'processed_rows' => 0,
            'uploaded_by' => $user->id,
        ]);

        try {
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-10 09:00:00', config('app.timezone')));

            $this->actingAs($user)->get(route('pusat.monthly-template.index'))
                ->assertOk()
                ->assertSeeText('Template dan unggah data bulanan')
                ->assertSeeText('Unduh template kosong')
                ->assertDontSeeText('Unduh data bulan lalu')
                ->assertSeeText('Unggah data bulanan')
                ->assertSee(route('pusat.monthly-submissions.store'))
                ->assertSeeText('Diproses')
                ->assertSeeText('5 dari 20 baris selesai')
                ->assertSeeText('Header file tidak sesuai.')
                ->assertSeeText('Cek status')
                ->assertDontSee('window.location.reload', false);
        } finally {
            CarbonImmutable::setTestNow();
            @unlink($sourcePath);
        }
    }

    public function test_previous_month_data_is_available_only_for_the_same_template_version(): void
    {
        Storage::fake('local');
        [$template, $sourcePath] = $this->importTemplate();
        $user = User::factory()->create(['role' => 'pusat', 'satker_id' => $template->satker_id, 'is_active' => true]);
        $index = route('pusat.monthly-template.index');
        $blank = route('pusat.monthly-template.download');
        $prefilled = route('pusat.monthly-template.download', ['isi' => 'data_sebelumnya']);
        $paths = [$sourcePath];

        try {
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-10 09:00:00', config('app.timezone')));
            $this->actingAs($user)->get($index)->assertDontSeeText('Unduh data bulan lalu');
            $this->get($prefilled)->assertNotFound();

            $submission = MonthlySubmission::query()->create([
                'satker_id' => $template->satker_id,
                'monthly_template_id' => $template->id,
                'tahun' => 2026,
                'bulan' => 12,
                'status' => 'success',
                'uploaded_by' => $user->id,
            ]);
            $this->get($index)->assertDontSeeText('Unduh data bulan lalu');

            $definition = $template->sheets()->firstOrFail();
            $submission->rows()->create([
                'monthly_template_sheet_id' => $definition->id,
                'row_number' => 5,
            ])->cells()->createMany([
                ['monthly_template_column_id' => $definition->columns[0]->id, 'cell_value' => 'ACEH'],
                ['monthly_template_column_id' => $definition->columns[1]->id, 'cell_value' => '0012'],
            ]);

            $this->get($index)->assertSeeText('Unduh template kosong')->assertSeeText('Unduh data bulan lalu');
            $download = $this->get($prefilled)->assertDownload('PRADATA-MQ-PUSLUH-2027-01-DATA-SEBELUMNYA.xlsx');
            $paths[] = $download->baseResponse->getFile()->getPathname();
            $workbook = IOFactory::load(end($paths));
            $sheet = $workbook->getSheetByName('DATA_01');
            $this->assertSame('Periode: 2027-01', $sheet->getCell('A2')->getValue());
            $this->assertSame('ACEH', $sheet->getCell('A5')->getValue());
            $this->assertSame('0012', $sheet->getCell('B5')->getValue());
            $this->assertNull($sheet->getCell('B9')->getValue());
            $this->assertSame('list', $sheet->getDataValidation('A5')->getType());
            $workbook->disconnectWorksheets();

            $download = $this->get($blank)->assertDownload('PRADATA-MQ-PUSLUH-2027-01.xlsx');
            $paths[] = $download->baseResponse->getFile()->getPathname();
            $workbook = IOFactory::load(end($paths));
            $sheet = $workbook->getSheetByName('DATA_01');
            $this->assertNull($sheet->getCell('A5')->getValue());
            $this->assertNull($sheet->getCell('B9')->getValue());
            $workbook->disconnectWorksheets();

            app(MonthlyTemplateImporter::class)->import($template->satker, $template->uploader, $sourcePath, 'updated.xlsx');
            $this->get($index)->assertSeeText('Unduh template kosong')->assertDontSeeText('Unduh data bulan lalu');
            $this->get($prefilled)->assertNotFound();

            CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-16 09:00:00', config('app.timezone')));
            $this->get($prefilled)->assertForbidden();
        } finally {
            CarbonImmutable::setTestNow();
            foreach ($paths as $path) {
                @unlink($path);
            }
        }
    }

    public function test_legacy_monthly_submissions_get_page_is_unavailable(): void
    {
        $satker = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);
        $user = User::factory()->create([
            'role' => 'pusat',
            'satker_id' => $satker->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)->get('/pusat/monthly-submissions')->assertMethodNotAllowed();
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
        $data->setCellValue('B9', 'Contoh');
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
