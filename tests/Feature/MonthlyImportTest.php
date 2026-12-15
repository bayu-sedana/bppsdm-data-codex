<?php

namespace Tests\Feature;

use App\Jobs\ImportMonthlyExcelJob;
use App\Models\MonthlyCell;
use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplate;
use App\Models\Satker;
use App\Models\User;
use App\Services\MonthlyTemplateImporter;
use App\Services\MonthlyUploadWindowService;
use App\Services\SpreadsheetWorkbookLoader;
use App\Services\WilayahValidatorService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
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
            [
                'provinsi' => 'ACEH', 'kab_kota' => 'Kota Banda Aceh',
                'kecamatan' => 'BAITURRAHMAN', 'desa' => 'SUKARAMAI', 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'provinsi' => 'DAERAH KHUSUS IBUKOTA JAKARTA', 'kab_kota' => 'KOTA JAKARTA PUSAT',
                'kecamatan' => 'GAMBIR', 'desa' => 'GAMBIR', 'created_at' => now(), 'updated_at' => now(),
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
            ['Aceh', 'kota banda aceh', '10'],
            ['JAWA TIMUR', 'KOTA SURABAYA', '20'],
        ]);

        $this->assertSame('success', $submission->fresh()->status);
        $this->assertSame(2, $submission->fresh()->total_rows);
        $this->assertSame(2, $submission->fresh()->processed_rows);
        $this->assertDatabaseCount('monthly_rows', 2);
        $this->assertDatabaseCount('monthly_cells', 6);
        $this->assertDatabaseHas('monthly_cells', ['cell_value' => 'ACEH']);
        $this->assertDatabaseHas('monthly_cells', ['cell_value' => 'Kota Banda Aceh']);
        $this->assertDatabaseCount('monthly_import_rows', 0);
        $this->actingAs($this->pusat)->get(route('pusat.monthly-submissions.working-file', $submission))->assertNotFound();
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
            ['Jawa Barat', 'Kota Surabaya', '20'],
        ]);

        $submission->refresh();
        $this->assertSame('failed', $submission->status);
        $this->assertStringContainsString('Sheet DATA_01 baris 6', $submission->error_message);
        $this->assertStringContainsString('hierarki master wilayah', $submission->error_message);
        $this->assertDatabaseCount('monthly_rows', 0);
    }

    public function test_working_file_uses_master_spelling_and_preserves_unmatched_wilayah(): void
    {
        $submission = $this->runImport([
            ['Aceh', 'kota banda aceh', '10'],
            ['DKI Jakarta', 'Kota Jakarta Pusat', '20'],
        ])->refresh();

        $this->assertSame('failed', $submission->status);
        $this->assertSame(1, $submission->failed_rows);
        $this->assertDatabaseCount('monthly_rows', 0);

        $response = $this->actingAs($this->pusat)
            ->get(route('pusat.monthly-submissions.working-file', $submission))
            ->assertDownload();
        $path = $response->baseResponse->getFile()->getPathname();
        $workbook = null;

        try {
            $workbook = IOFactory::load($path);
            $sheet = $workbook->getSheetByName('DATA_01');
            $this->assertSame('ACEH', $sheet->getCell('A5')->getValue());
            $this->assertSame('Kota Banda Aceh', $sheet->getCell('B5')->getValue());
            $this->assertNull($sheet->getCell('D5')->getValue());
            $this->assertSame('DKI Jakarta', $sheet->getCell('A6')->getValue());
            $this->assertSame('Kota Jakarta Pusat', $sheet->getCell('B6')->getValue());
            $this->assertStringContainsString("Provinsi 'DKI Jakarta' tidak sesuai", $sheet->getCell('D6')->getValue());
            $this->assertSame('FFB91C1C', $sheet->getStyle('D6')->getFont()->getColor()->getARGB());
        } finally {
            $workbook?->disconnectWorksheets();
            @unlink($path);
        }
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
        $this->assertDatabaseCount('monthly_import_rows', 0);
        $this->actingAs($this->pusat)->get(route('pusat.monthly-submissions.working-file', $submission))->assertNotFound();
    }

    public function test_working_file_preserves_every_examined_row_and_can_be_corrected_and_reuploaded(): void
    {
        config(['import.chunk_size' => 1, 'import.progress_interval' => 1]);
        $published = $this->runImport([['JAWA BARAT', 'KOTA BANDUNG', '10']]);
        $failed = $this->runImport([
            ['JAWA BARAT', 'KOTA BANDUNG', '0011'],
            ['', 'KOTA PALSU', '0012'],
            ['', '', ''],
            ['JAWA TIMUR', 'KOTA SURABAYA', '0013'],
        ], secondSheetRows: [
            ['JAWA BARAT', 'KOTA SURABAYA', '0014'],
            ['JAWA TIMUR', 'KOTA SURABAYA', '0015'],
        ])->refresh();

        $this->assertSame('failed', $failed->status);
        $this->assertSame(5, $failed->total_rows);
        $this->assertSame(5, $failed->processed_rows);
        $this->assertSame(2, $failed->failed_rows);
        $this->assertDatabaseCount('monthly_import_rows', 5);
        $this->assertDatabaseCount('monthly_rows', 1);
        $this->assertSame('success', $published->fresh()->status);
        $this->assertDatabaseHas('monthly_cells', ['cell_value' => '10']);

        $url = route('pusat.monthly-submissions.working-file', $failed);
        $otherSatker = Satker::query()->create(['kode' => 'PUSDIK', 'nama' => 'Pusat Pendidikan']);
        $otherUser = User::factory()->create(['satker_id' => $otherSatker->id, 'role' => 'pusat', 'is_active' => true]);
        $this->actingAs($otherUser)->get($url)->assertForbidden();

        $path = null;
        $workbook = null;
        try {
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-20 09:00:00', config('app.timezone')));
            $this->actingAs($this->pusat)->get(route('pusat.monthly-template.index'))
                ->assertSeeText('2 baris gagal validasi')
                ->assertSeeText('5 dari 5 baris selesai')
                ->assertSeeText('Unduh berkas kerja (Excel)')
                ->assertSee($url);
            $response = $this->get($url)->assertDownload('PRADATA-MQ-KERJA-PUSLUH-2026-10.xlsx');
            $path = $response->baseResponse->getFile()->getPathname();
            $workbook = IOFactory::load($path);
            $this->assertSame(['Daftar Isi', 'DATA_01', 'DATA_02', '__META'], $workbook->getSheetNames());
            $firstSheet = $workbook->getSheetByName('DATA_01');
            $secondSheet = $workbook->getSheetByName('DATA_02');
            $this->assertSame('Periode: 2026-10', $firstSheet->getCell('A2')->getValue());
            $this->assertSame('gagal_import', $firstSheet->getCell('D4')->getValue());
            $this->assertSame('gagal_import', $secondSheet->getCell('D4')->getValue());
            $this->assertSame('0011', $firstSheet->getCell('C5')->getValue());
            $this->assertNull($firstSheet->getCell('D5')->getValue());
            $this->assertStringContainsString('wilayah wajib diisi', $firstSheet->getCell('D6')->getValue());
            $this->assertStringContainsString('referensi database', $firstSheet->getCell('D6')->getValue());
            $this->assertNull($firstSheet->getCell('C7')->getValue());
            $this->assertSame('0013', $firstSheet->getCell('C8')->getValue());
            $this->assertNull($firstSheet->getCell('D8')->getValue());
            $this->assertStringContainsString('hierarki master wilayah', $secondSheet->getCell('D5')->getValue());
            $this->assertSame('0015', $secondSheet->getCell('C6')->getValue());
            $this->assertNull($secondSheet->getCell('D6')->getValue());
            $this->assertSame('JAWA BARAT', $firstSheet->getCell('E5')->getValue());
            $this->assertSame('list', $firstSheet->getDataValidation('A5')->getType());

            $firstSheet->setCellValue('A6', 'JAWA BARAT')->setCellValue('B6', 'KOTA BANDUNG');
            $secondSheet->setCellValue('B5', 'KOTA BANDUNG');
            (new Xlsx($workbook))->save($path);

            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-10 09:00:00', config('app.timezone')));
            $this->post(route('pusat.monthly-submissions.store'), [
                'file' => UploadedFile::fake()->createWithContent('berkas-diperbaiki.xlsx', file_get_contents($path)),
            ])->assertRedirect(route('pusat.monthly-template.index'));

            $updated = MonthlySubmission::query()->where('status', 'success')->sole();
            $this->assertNotSame($published->id, $updated->id);
            $this->assertSame(5, $updated->total_rows);
            $this->assertSame(0, $updated->failed_rows);
            $this->assertSame(0, $updated->importRows()->count());
            $this->assertDatabaseCount('monthly_rows', 5);
            $this->assertDatabaseHas('monthly_cells', ['cell_value' => '0012']);
            $this->assertDatabaseMissing('monthly_cells', ['cell_value' => '10']);
        } finally {
            CarbonImmutable::setTestNow();
            $workbook?->disconnectWorksheets();
            if ($path !== null) {
                @unlink($path);
            }
        }
    }

    public function test_worker_failure_discards_incomplete_working_data(): void
    {
        $submission = $this->runImport([['JAWA BARAT', 'KOTA SURABAYA', '10']])->refresh();
        $submission->update(['status' => 'processing', 'failed_rows' => 0]);

        (new ImportMonthlyExcelJob($submission))->failed(new RuntimeException('Pemeriksaan terhenti.'));

        $this->assertSame('failed', $submission->fresh()->status);
        $this->assertSame(0, $submission->fresh()->processed_rows);
        $this->assertDatabaseCount('monthly_import_rows', 0);
        $this->actingAs($this->pusat)->get(route('pusat.monthly-submissions.working-file', $submission))->assertNotFound();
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
        $otherSatker = Satker::query()->create(['kode' => 'PUSDIK', 'nama' => 'Pusat Pendidikan']);

        try {
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-15 23:59:59', config('app.timezone')));
            $response = $this->actingAs($this->pusat)->post(route('pusat.monthly-submissions.store'), [
                'satker_id' => $otherSatker->id,
                'tahun' => 2025,
                'bulan' => 8,
                'file' => UploadedFile::fake()->createWithContent('data.xlsx', file_get_contents($file)),
            ]);

            $response->assertRedirect(route('pusat.monthly-template.index'));
            $this->assertDatabaseHas('monthly_submissions', [
                'satker_id' => $this->satker->getKey(), 'tahun' => 2026, 'bulan' => 10, 'status' => 'pending',
            ]);
            Queue::assertPushedOn('excel-imports', ImportMonthlyExcelJob::class);

            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-18 23:59:59', config('app.timezone')));
            $this->post(route('pusat.monthly-submissions.store'), [
                'file' => UploadedFile::fake()->createWithContent('data-late.xlsx', file_get_contents($file)),
            ])->assertForbidden();

            $window = app(MonthlyUploadWindowService::class);
            $window->extend($window->period(2026, 10), $this->admin);
            $this->post(route('pusat.monthly-submissions.store'), [
                'file' => UploadedFile::fake()->createWithContent('data-extended.xlsx', file_get_contents($file)),
            ])->assertRedirect(route('pusat.monthly-template.index'));

            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-19 00:00:00', config('app.timezone')));
            $this->post(route('pusat.monthly-submissions.store'), [
                'file' => UploadedFile::fake()->createWithContent('data-late.xlsx', file_get_contents($file)),
            ])->assertForbidden();
            $this->assertDatabaseCount('monthly_submissions', 2);
        } finally {
            CarbonImmutable::setTestNow();
            @unlink($file);
        }
    }

    public function test_admin_can_update_current_and_past_months_after_the_pusat_deadline(): void
    {
        $this->assertNull($this->admin->satker_id);
        $original = $this->runImport([['JAWA BARAT', 'KOTA BANDUNG', '10']]);
        $valid = $this->makeWorkbook([['JAWA BARAT', 'KOTA BANDUNG', '99']]);
        $invalid = $this->makeWorkbook([['WILAYAH SALAH', 'KOTA BANDUNG', '88']]);
        $history = ['satker_id' => $this->satker->id, 'tahun' => 2026, 'bulan' => 10];
        $current = array_replace($history, ['bulan' => 11]);
        $index = route('admin.monthly-template.index', $history);
        $store = route('admin.monthly-submissions.store');
        $workingPath = null;

        try {
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-20 09:00:00', config('app.timezone')));
            $this->actingAs($this->admin)->get(route('monthly-data.index'))
                ->assertSee(route('admin.monthly-template.index'));
            $this->get(route('admin.monthly-template.index'))
                ->assertSeeText('Pilih satker dan periode')->assertDontSeeText('Kirim ke antrean impor');
            $this->get($index)
                ->assertSeeText('Tujuan unggah PUSLUH')
                ->assertSeeText('Kirim ke antrean impor')
                ->assertSee('href="'.e($index).'"', false);
            $this->post($store, $history)->assertRedirect($index)->assertSessionHasErrors('file');

            $this->post($store, $current + [
                'file' => UploadedFile::fake()->createWithContent('current.xlsx', file_get_contents($valid)),
            ])->assertRedirect(route('admin.monthly-template.index', $current));
            $currentSubmission = MonthlySubmission::query()->where($current)->sole();
            $this->assertSame('success', $currentSubmission->status);

            $this->post($store, $history + [
                'file' => UploadedFile::fake()->createWithContent('past.xlsx', file_get_contents($invalid)),
            ])->assertRedirect($index);
            $failed = MonthlySubmission::query()->where($history)->where('status', 'failed')->sole();
            $this->assertSame('success', $original->fresh()->status);
            $this->assertSame($this->admin->id, $failed->uploaded_by);
            $workingUrl = route('admin.monthly-submissions.working-file', $failed);
            $this->get($index)->assertSee($workingUrl);
            $this->get(route('admin.monthly-template.index', $current))->assertDontSee($workingUrl);
            $working = $this->get($workingUrl)->assertDownload('PRADATA-MQ-KERJA-PUSLUH-2026-10.xlsx');
            $workingPath = $working->baseResponse->getFile()->getPathname();

            $this->post($store, $history + [
                'file' => UploadedFile::fake()->createWithContent('past-corrected.xlsx', file_get_contents($valid)),
            ])->assertRedirect($index);
            $updated = MonthlySubmission::query()->where($history)->where('status', 'success')->sole();
            $this->assertSame($this->admin->id, $updated->uploaded_by);
            $this->assertStringStartsWith('monthly-uploads/PUSLUH/2026-10/', $updated->file_path);
            $this->assertSame('99', $updated->rows()->sole()->cells()->where('cell_value', '99')->sole()->cell_value);
            $this->assertModelMissing($original);
            $this->assertModelExists($currentSubmission);
            $this->assertDatabaseCount('monthly_periods', 0);

            $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
            foreach ([$this->pusat, $viewer] as $user) {
                $this->actingAs($user)->get($index)->assertForbidden();
                $this->get(route('admin.monthly-template.download', $history))->assertForbidden();
                $this->post($store, $history)->assertForbidden();
                $this->get($workingUrl)->assertForbidden();
            }
        } finally {
            CarbonImmutable::setTestNow();
            @unlink($valid);
            @unlink($invalid);
            if ($workingPath) {
                @unlink($workingPath);
            }
        }
    }

    public function test_admin_monthly_routes_validate_the_satker_and_period(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-20', config('app.timezone')));

        try {
            $this->actingAs($this->admin);
            $store = route('admin.monthly-submissions.store');
            $index = route('admin.monthly-template.index');
            $download = route('admin.monthly-template.download');
            $future = ['satker_id' => $this->satker->id, 'tahun' => 2026, 'bulan' => 11];

            $this->get(route('admin.monthly-template.index', $future))
                ->assertRedirect($index)->assertSessionHasErrors(['bulan' => 'Pilih bulan berjalan atau bulan sebelumnya.']);
            $this->followingRedirects()->get(route('admin.monthly-template.index', $future))
                ->assertSeeText('Pilih bulan berjalan atau bulan sebelumnya.');
            $this->getJson($download)->assertUnprocessable()->assertJsonValidationErrors(['satker_id', 'tahun', 'bulan']);
            $this->getJson(route('admin.monthly-template.download', $future))
                ->assertUnprocessable()->assertJsonValidationErrors('bulan');
            $this->postJson($store, $future)->assertUnprocessable()->assertJsonValidationErrors('bulan');
            $this->postJson($store, ['satker_id' => 999999, 'tahun' => 1999, 'bulan' => 13])
                ->assertUnprocessable()->assertJsonValidationErrors(['satker_id', 'tahun', 'bulan']);
            $this->assertDatabaseCount('monthly_submissions', 0);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $rows
     * @param  array<int, string>  $sourceProvinces
     * @param  array<int, array{0: string, 1: string, 2: string}>  $secondSheetRows
     */
    private function runImport(
        array $rows,
        array $sourceProvinces = ['JAWA BARAT', 'JAWA TIMUR', 'ACEH', 'DAERAH KHUSUS IBUKOTA JAKARTA'],
        string $firstHeader = 'Provinsi',
        array $secondSheetRows = [],
    ): MonthlySubmission {
        $path = $this->makeWorkbook($rows, $sourceProvinces, $firstHeader, $secondSheetRows);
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
     * @param  array<int, array{0: string, 1: string, 2: string}>  $secondSheetRows
     */
    private function makeWorkbook(
        array $rows = [],
        array $sourceProvinces = ['JAWA BARAT', 'JAWA TIMUR', 'ACEH', 'DAERAH KHUSUS IBUKOTA JAKARTA'],
        string $firstHeader = 'Provinsi',
        array $secondSheetRows = [],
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
        foreach (['KOTA BANDUNG', 'KOTA SURABAYA', 'KOTA BANDA ACEH', 'KOTA JAKARTA PUSAT'] as $offset => $regency) {
            $data->setCellValue([6, $offset + 5], $regency);
        }
        $second = clone $data;
        $second->setTitle('DATA_02');
        $workbook->addSheet($second);
        $data->fromArray($rows, '', 'A5');
        $second->fromArray($secondSheetRows, '', 'A5');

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
