<?php

namespace Tests\Feature;

use App\Jobs\ImportMonthlyExcelJob;
use App\Models\MonthlyCell;
use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplate;
use App\Models\Satker;
use App\Models\User;
use App\Services\MonthlyTemplateImporter;
use App\Services\SpreadsheetWorkbookLoader;
use App\Services\WilayahValidatorService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MonthlyImportTest extends TestCase
{
    use RefreshDatabase;

    private Satker $satker;

    private User $admin;

    private User $pusat;

    private MonthlyTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->satker = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->pusat = User::factory()->create([
            'satker_id' => $this->satker->getKey(),
            'role' => 'pusat',
            'is_active' => true,
        ]);

        DB::table('master_wilayahs')->insert([
            [
                'provinsi' => 'JAWA BARAT', 'kab_kota' => 'KOTA BANDUNG',
                'kecamatan' => 'COBLONG', 'desa' => 'DAGO', 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'provinsi' => 'JAWA TIMUR', 'kab_kota' => 'KOTA SURABAYA',
                'kecamatan' => 'GUBENG', 'desa' => 'AIRLANGGA', 'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        $templatePath = $this->makeWorkbook();
        $this->template = app(MonthlyTemplateImporter::class)->import(
            $this->satker,
            $this->admin,
            $templatePath,
            'template.xlsx',
        );
        @unlink($templatePath);
    }

    public function test_valid_file_is_imported_to_eav_tables(): void
    {
        $submission = $this->runImport([
            ['JAWA BARAT', 'KOTA BANDUNG', '10'],
            ['JAWA TIMUR', 'KOTA SURABAYA', '20'],
        ]);

        $this->assertSame('success', $submission->fresh()->status);
        $this->assertSame(2, $submission->fresh()->total_rows);
        $this->assertSame(2, $submission->fresh()->processed_rows);
        $this->assertDatabaseCount('monthly_rows', 2);
        $this->assertDatabaseCount('monthly_cells', 6);
        $this->assertDatabaseHas('monthly_cells', ['cell_value' => 'JAWA BARAT']);
    }

    public function test_manipulated_source_value_fails_entire_import_against_database_references(): void
    {
        $submission = $this->runImport(
            [
                ['JAWA BARAT', 'KOTA BANDUNG', '10'],
                ['PROVINSI PALSU', 'KOTA BANDUNG', '20'],
            ],
            sourceProvinces: ['JAWA BARAT', 'JAWA TIMUR', 'PROVINSI PALSU'],
        );

        $submission->refresh();
        $this->assertSame('failed', $submission->status);
        $this->assertStringContainsString('baris 6 kolom Provinsi', $submission->error_message);
        $this->assertStringContainsString('referensi database', $submission->error_message);
        $this->assertDatabaseCount('monthly_rows', 0);
        $this->assertDatabaseCount('monthly_cells', 0);
    }

    public function test_wrong_wilayah_hierarchy_fails_entire_import(): void
    {
        $submission = $this->runImport([
            ['JAWA BARAT', 'KOTA BANDUNG', '10'],
            ['JAWA BARAT', 'KOTA SURABAYA', '20'],
        ]);

        $submission->refresh();
        $this->assertSame('failed', $submission->status);
        $this->assertStringContainsString('Sheet DATA_01 baris 6', $submission->error_message);
        $this->assertStringContainsString('hierarki master wilayah', $submission->error_message);
        $this->assertDatabaseCount('monthly_rows', 0);
    }

    public function test_header_mismatch_fails_before_any_eav_rows_are_saved(): void
    {
        $submission = $this->runImport(
            [['JAWA BARAT', 'KOTA BANDUNG', '10']],
            firstHeader: 'Provinsi Diubah',
        );

        $submission->refresh();
        $this->assertSame('failed', $submission->status);
        $this->assertStringContainsString('header', $submission->error_message);
        $this->assertDatabaseCount('monthly_rows', 0);
    }

    public function test_successful_reupload_replaces_previous_period_data(): void
    {
        $first = $this->runImport([['JAWA BARAT', 'KOTA BANDUNG', '10']]);
        $this->assertSame('success', $first->fresh()->status);

        $second = $this->runImport([['JAWA BARAT', 'KOTA BANDUNG', '99']]);

        $this->assertSame('success', $second->fresh()->status);
        $this->assertDatabaseMissing('monthly_submissions', ['id' => $first->getKey()]);
        $this->assertDatabaseCount('monthly_submissions', 1);
        $this->assertDatabaseCount('monthly_rows', 1);
        $this->assertSame('99', MonthlyCell::query()->where('cell_value', '99')->value('cell_value'));
    }

    public function test_pusat_upload_dispatches_job_only_during_active_window(): void
    {
        Queue::fake();
        $file = $this->makeWorkbook([['JAWA BARAT', 'KOTA BANDUNG', '10']]);

        try {
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-10 09:00:00', config('app.timezone')));
            $response = $this->actingAs($this->pusat)->post(route('pusat.monthly-submissions.store'), [
                'file' => UploadedFile::fake()->createWithContent('data.xlsx', file_get_contents($file)),
            ]);

            $response->assertRedirect(route('pusat.monthly-template.index'));
            $this->assertDatabaseHas('monthly_submissions', [
                'satker_id' => $this->satker->getKey(), 'tahun' => 2026, 'bulan' => 10, 'status' => 'pending',
            ]);
            Queue::assertPushedOn('excel-imports', ImportMonthlyExcelJob::class);

            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-20 09:00:00', config('app.timezone')));
            $this->actingAs($this->pusat)->post(route('pusat.monthly-submissions.store'), [
                'file' => UploadedFile::fake()->createWithContent('data-late.xlsx', file_get_contents($file)),
            ])->assertForbidden();
            $this->assertDatabaseCount('monthly_submissions', 1);
        } finally {
            CarbonImmutable::setTestNow();
            @unlink($file);
        }
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $rows
     * @param  array<int, string>  $sourceProvinces
     */
    private function runImport(
        array $rows,
        array $sourceProvinces = ['JAWA BARAT', 'JAWA TIMUR'],
        string $firstHeader = 'Provinsi',
    ): MonthlySubmission {
        $path = $this->makeWorkbook($rows, $sourceProvinces, $firstHeader);
        $storedPath = 'monthly-uploads/test/'.uniqid('', true).'.xlsx';
        Storage::disk('local')->put($storedPath, file_get_contents($path));
        @unlink($path);

        $submission = MonthlySubmission::query()->create([
            'satker_id' => $this->satker->getKey(),
            'monthly_template_id' => $this->template->getKey(),
            'tahun' => 2026,
            'bulan' => 10,
            'file_path' => $storedPath,
            'status' => 'pending',
            'uploaded_by' => $this->pusat->getKey(),
        ]);

        (new ImportMonthlyExcelJob($submission))->handle(
            app(WilayahValidatorService::class),
            app(SpreadsheetWorkbookLoader::class),
        );

        return $submission;
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $rows
     * @param  array<int, string>  $sourceProvinces
     */
    private function makeWorkbook(
        array $rows = [],
        array $sourceProvinces = ['JAWA BARAT', 'JAWA TIMUR'],
        string $firstHeader = 'Provinsi',
    ): string {
        $workbook = new Spreadsheet;
        $contents = $workbook->getActiveSheet();
        $contents->setTitle('Daftar Isi');
        $contents->setCellValue('A1', 'Daftar Isi');

        $data = new Worksheet($workbook, 'DATA_01');
        $workbook->addSheet($data);
        $data->setCellValue('A1', 'Jumlah menurut wilayah');
        $data->setCellValue('A2', 'Periode: 2026-10');
        $data->setCellValue('A4', $firstHeader);
        $data->setCellValue('B4', 'Kabupaten/Kota');
        $data->setCellValue('C4', 'Jumlah');
        $data->setCellValue('E4', 'Provinsi');
        $data->setCellValue('F4', 'Kabupaten/Kota');

        foreach ($sourceProvinces as $offset => $province) {
            $data->setCellValue([5, $offset + 5], $province);
        }
        foreach (['KOTA BANDUNG', 'KOTA SURABAYA'] as $offset => $regency) {
            $data->setCellValue([6, $offset + 5], $regency);
        }
        foreach ($rows as $offset => $row) {
            $rowNumber = $offset + 5;
            foreach ($row as $columnOffset => $value) {
                $data->setCellValue([$columnOffset + 1, $rowNumber], $value);
            }
        }

        $meta = new Worksheet($workbook, '__META');
        $meta->setSheetState(Worksheet::SHEETSTATE_VERYHIDDEN);
        $meta->setCellValue('A2', 'source_code');
        $meta->setCellValue('B2', 'PUSLUH');
        $workbook->addSheet($meta);

        $path = tempnam(sys_get_temp_dir(), 'monthly-import-').'.xlsx';
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        return $path;
    }
}
