<?php

namespace Tests\Feature;

use App\Jobs\CheckQuarterlyLinksJob;
use App\Jobs\EnrichKusukaNikJob;
use App\Jobs\ImportQuarterlyExcelJob;
use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Models\Satker;
use App\Models\User;
use App\Services\QuarterlyLinkValidatorService;
use App\Services\QuarterlyTemplateParser;
use App\Services\QuarterlyWorkingFileExportService;
use App\Services\SpreadsheetWorkbookLoader;
use App\Services\WilayahValidatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class QuarterlyImportTest extends TestCase
{
    use RefreshDatabase;

    private Satker $satker;

    private User $admin;

    private User $pusat;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();

        $this->satker = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->pusat = User::factory()->create([
            'satker_id' => $this->satker->getKey(),
            'role' => 'pusat',
            'is_active' => true,
        ]);

        DB::table('master_wilayahs')->insert([
            'provinsi' => 'JAWA BARAT',
            'kab_kota' => 'KOTA BANDUNG',
            'kecamatan' => 'COBLONG',
            'desa' => 'DAGO',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_valid_quarterly_file_is_imported_and_enrichment_is_dispatched(): void
    {
        $submission = $this->runImport('MASYARAKAT_DILATIH', [
            $this->masyarakatRow('3201010101010001', 'Nama Pertama'),
            $this->masyarakatRow('3201010101010002', 'Nama Kedua'),
        ]);

        $submission->refresh();
        $this->assertSame('success', $submission->import_status);
        $this->assertSame('pending', $submission->enrichment_status);
        $this->assertSame(2, $submission->total_rows);
        $this->assertSame(2, $submission->processed_rows);
        $this->assertDatabaseCount('quarterly_masyarakat_dilatih', 2);
        $this->assertDatabaseHas('quarterly_masyarakat_dilatih', [
            'nik' => '3201010101010001',
            'provinsi' => 'JAWA BARAT',
            'kab_kota' => 'KOTA BANDUNG',
        ]);
        Queue::assertPushedOn('kusuka-enrichment', EnrichKusukaNikJob::class);
    }

    public function test_kusuka_check_can_be_disabled_during_import(): void
    {
        config()->set('services.kusuka.check_enabled', false);

        $submission = $this->runImport('MASYARAKAT_DILATIH', [
            $this->masyarakatRow('3201010101010001', 'Nama Pertama'),
        ]);

        $submission->refresh();
        $this->assertSame('success', $submission->import_status);
        $this->assertSame('completed', $submission->enrichment_status);
        Queue::assertNotPushed(EnrichKusukaNikJob::class);
    }

    public function test_invalid_nik_fails_entire_import(): void
    {
        $submission = $this->runImport('MASYARAKAT_DILATIH', [
            $this->masyarakatRow('3201010101010001', 'Valid'),
            $this->masyarakatRow('3201ABC', 'Tidak Valid'),
        ]);

        $submission->refresh();
        $this->assertSame('failed', $submission->import_status);
        $this->assertSame(2, $submission->total_rows);
        $this->assertSame(2, $submission->processed_rows);
        $this->assertStringContainsString('NIK wajib tepat 16 digit angka', $submission->error_message);
        $this->assertDatabaseCount('quarterly_masyarakat_dilatih', 0);
        Queue::assertNotPushed(EnrichKusukaNikJob::class);
    }

    public function test_wrong_wilayah_hierarchy_fails_entire_import(): void
    {
        $row = $this->masyarakatRow('3201010101010001', 'Nama');
        $row[11] = 'KOTA SURABAYA';
        $submission = $this->runImport('MASYARAKAT_DILATIH', [$row]);

        $this->assertSame('failed', $submission->fresh()->import_status);
        $this->assertStringContainsString('hierarki master wilayah', $submission->fresh()->error_message);
        $this->assertDatabaseCount('quarterly_masyarakat_dilatih', 0);
    }

    public function test_successful_reupload_replaces_same_satker_dataset_and_period(): void
    {
        $first = $this->runImport('MASYARAKAT_DILATIH', [
            $this->masyarakatRow('3201010101010001', 'Data Lama'),
        ]);
        $this->assertSame('success', $first->fresh()->import_status);

        $second = $this->runImport('MASYARAKAT_DILATIH', [
            $this->masyarakatRow('3201010101010002', 'Data Baru'),
        ]);

        $this->assertSame('success', $second->fresh()->import_status);
        $this->assertDatabaseMissing('quarterly_submissions', ['id' => $first->getKey()]);
        $this->assertDatabaseCount('quarterly_submissions', 1);
        $this->assertDatabaseCount('quarterly_masyarakat_dilatih', 1);
        $this->assertDatabaseHas('quarterly_masyarakat_dilatih', ['nama' => 'Data Baru']);
        $this->assertDatabaseMissing('quarterly_masyarakat_dilatih', ['nama' => 'Data Lama']);
    }

    public function test_peserta_didik_normalizes_secondary_nik_column(): void
    {
        $row = array_fill(0, 47, '');
        $row[0] = 'Peserta Dua';
        $row[13] = 'DAGO';
        $row[14] = 'COBLONG';
        $row[15] = 'JAWA BARAT';
        $row[16] = 'KOTA BANDUNG';
        $row[39] = "'3201010101010005";
        $row[45] = "'3201010101010006";

        $submission = $this->runImport('PESERTA_DIDIK', [$row]);

        $this->assertSame('success', $submission->fresh()->import_status);
        $this->assertDatabaseHas('quarterly_peserta_didik', [
            'nik_kepala_keluarga' => '3201010101010005',
            'nik_peserta_didik' => '3201010101010006',
        ]);
    }

    public function test_peserta_validates_participant_region_but_skips_parent_region(): void
    {
        $row = array_fill(0, 47, '');
        $row[0] = 'Peserta Satu';
        $row[13] = 'DAGO';
        $row[14] = 'COBLONG';
        $row[15] = 'JAWA BARAT';
        $row[16] = 'KOTA BANDUNG';
        $row[32] = 'DESA ORANG TUA TIDAK ADA';
        $row[33] = 'KECAMATAN ORANG TUA TIDAK ADA';
        $row[34] = 'KABUPATEN ORANG TUA TIDAK ADA';
        $row[39] = '3201010101010003';

        $submission = $this->runImport('PESERTA_DIDIK', [$row]);

        $this->assertSame('success', $submission->fresh()->import_status);
        $this->assertDatabaseHas('quarterly_peserta_didik', [
            'nik_kepala_keluarga' => '3201010101010003',
            'desa_kel' => 'DAGO',
            'desa_kel_2' => 'DESA ORANG TUA TIDAK ADA',
        ]);
    }

    public function test_kelompok_uses_row_seven_and_strict_nik_column(): void
    {
        Http::fake();

        $submission = $this->runImport('KELOMPOK_DISULUH', [
            $this->kelompokRow('3201010101010004', 'Kelompok Mina', 'https://profil.example.test/mina'),
        ]);

        $this->assertSame('success', $submission->fresh()->import_status);
        $this->assertDatabaseHas('quarterly_kelompok_disuluh', [
            'nama_kelompok' => 'Kelompok Mina',
            'nik_ketua_kelompok' => '3201010101010004',
            'link_profil' => 'https://profil.example.test/mina',
        ]);
    }

    public function test_kelompok_links_are_required(): void
    {
        $submission = $this->runImport('KELOMPOK_DISULUH', [
            $this->kelompokRow('3201010101010004', 'Kelompok Mina', ''),
        ]);

        $this->assertSame('failed', $submission->fresh()->import_status);
        $this->assertStringContainsString(
            'Sheet KELOMPOK_DISULUH baris 7 kolom link_profil: wajib diisi dengan tautan (URL)',
            $submission->fresh()->error_message,
        );
        $this->assertDatabaseCount('quarterly_kelompok_disuluh', 0);
    }

    public function test_kelompok_links_must_be_valid_urls(): void
    {
        $submission = $this->runImport('KELOMPOK_DISULUH', [
            $this->kelompokRow('3201010101010004', 'Kelompok Mina', 'bukan-url'),
        ]);

        $this->assertSame('failed', $submission->fresh()->import_status);
        $this->assertStringContainsString(
            'Sheet KELOMPOK_DISULUH baris 7 kolom link_profil: harus berupa tautan (URL) valid',
            $submission->fresh()->error_message,
        );
        $this->assertDatabaseCount('quarterly_kelompok_disuluh', 0);
    }

    public function test_kelompok_cell_with_multiple_urls_is_rejected_with_row_and_column(): void
    {
        $submission = $this->runImport('KELOMPOK_DISULUH', [
            $this->kelompokRow(
                '3201010101010004',
                'Kelompok Mina',
                'https://profil.example.test/satu, https://profil.example.test/dua',
            ),
        ]);

        $this->assertSame('failed', $submission->fresh()->import_status);
        $this->assertStringContainsString(
            'Sheet KELOMPOK_DISULUH baris 7 kolom link_profil: harus berupa tautan (URL) valid',
            $submission->fresh()->error_message,
        );
        $this->assertDatabaseCount('quarterly_kelompok_disuluh', 0);
    }

    public function test_kelompok_accepts_nik_with_leading_apostrophe(): void
    {
        Http::fake(['*' => Http::response('', 200)]);

        $submission = $this->runImport('KELOMPOK_DISULUH', [
            $this->kelompokRow("'5108010507790011", 'Kelompok Mina'),
        ]);

        $this->assertSame('success', $submission->fresh()->import_status);
        $this->assertDatabaseHas('quarterly_kelompok_disuluh', [
            'nik_ketua_kelompok' => '5108010507790011',
        ]);
    }

    public function test_kelompok_accepts_nik_with_typographic_apostrophe(): void
    {
        Http::fake(['*' => Http::response('', 200)]);

        $submission = $this->runImport('KELOMPOK_DISULUH', [
            $this->kelompokRow('’5108010507790012', 'Kelompok Tani'),
        ]);

        $this->assertSame('success', $submission->fresh()->import_status);
        $this->assertDatabaseHas('quarterly_kelompok_disuluh', [
            'nik_ketua_kelompok' => '5108010507790012',
        ]);
    }

    public function test_nik_that_is_still_invalid_after_cleaning_is_rejected(): void
    {
        $submission = $this->runImport('KELOMPOK_DISULUH', [
            $this->kelompokRow("'123456", 'Kelompok Mina'),
        ]);

        $this->assertSame('failed', $submission->fresh()->import_status);
        $this->assertStringContainsString(
            'kolom nik_ketua_kelompok: NIK wajib tepat 16 digit angka',
            $submission->fresh()->error_message,
        );
        $this->assertDatabaseCount('quarterly_kelompok_disuluh', 0);
    }

    public function test_kelompok_link_reachability_is_checked_in_the_background(): void
    {
        $submission = $this->runImport('KELOMPOK_DISULUH', [
            $this->kelompokRow('3201010101010004', 'Kelompok Mina', 'https://profil.example.test/mina'),
        ]);

        $this->assertSame('success', $submission->fresh()->import_status);
        $this->assertSame('pending', $submission->fresh()->link_check_status);
        Queue::assertPushedOn('link-checks', CheckQuarterlyLinksJob::class);
    }

    public function test_kelompok_links_cannot_repeat_within_a_row(): void
    {
        $submission = $this->runImport('KELOMPOK_DISULUH', [
            $this->kelompokRow(
                '3201010101010004',
                'Kelompok Mina',
                'https://contoh.example.test/sama',
                'https://contoh.example.test/sama',
            ),
        ]);

        $this->assertSame('failed', $submission->fresh()->import_status);
        $this->assertStringContainsString(
            'kolom link_pengesahan: tautan tidak boleh sama dengan kolom link_profil pada baris yang sama',
            $submission->fresh()->error_message,
        );
        $this->assertDatabaseCount('quarterly_kelompok_disuluh', 0);
    }

    public function test_kelompok_links_cannot_repeat_across_rows(): void
    {
        $duplicate = 'https://profil.example.test/duplikat';

        $submission = $this->runImport('KELOMPOK_DISULUH', [
            $this->kelompokRow('3201010101010004', 'Kelompok Mina', $duplicate),
            $this->kelompokRow('3201010101010005', 'Kelompok Tani', $duplicate),
        ]);

        $this->assertSame('failed', $submission->fresh()->import_status);
        $this->assertStringContainsString(
            'baris 8 kolom link_profil: tautan duplikat dengan baris 7 kolom link_profil',
            $submission->fresh()->error_message,
        );
        $this->assertDatabaseCount('quarterly_kelompok_disuluh', 0);
    }

    public function test_pusat_upload_selects_period_and_dispatches_excel_job_without_cutoff(): void
    {
        $template = $this->template('MASYARAKAT_DILATIH');
        $path = $this->makeWorkbook('MASYARAKAT_DILATIH', [$this->masyarakatRow('3201010101010001', 'Nama')]);

        try {
            $response = $this->actingAs($this->pusat)->post(route('pusat.quarterly-submissions.store'), [
                'tahun' => 2026,
                'triwulan' => 4,
                'file' => UploadedFile::fake()->createWithContent('data.xlsx', file_get_contents($path)),
            ]);

            $response->assertRedirect(route('pusat.quarterly-template.index'));
            $this->assertDatabaseHas('quarterly_submissions', [
                'quarterly_template_id' => $template->getKey(),
                'tahun' => 2026,
                'triwulan' => 4,
                'import_status' => 'pending',
            ]);
            Queue::assertPushedOn('excel-imports', ImportQuarterlyExcelJob::class);
        } finally {
            @unlink($path);
        }
    }

    /** @param array<int, array<int, string>> $rows */
    private function runImport(string $dataset, array $rows): QuarterlySubmission
    {
        $template = $this->template($dataset);
        $path = $this->makeWorkbook($dataset, $rows);
        $storedPath = 'quarterly-uploads/test/'.uniqid('', true).'.xlsx';
        Storage::disk('local')->put($storedPath, file_get_contents($path));
        @unlink($path);

        $submission = QuarterlySubmission::query()->create([
            'satker_id' => $this->satker->getKey(),
            'quarterly_template_id' => $template->getKey(),
            'nama_data' => $dataset,
            'tahun' => 2026,
            'triwulan' => 3,
            'file_path' => $storedPath,
            'import_status' => 'pending',
            'enrichment_status' => 'pending',
            'uploaded_by' => $this->pusat->getKey(),
        ]);

        (new ImportQuarterlyExcelJob($submission))->handle(
            app(WilayahValidatorService::class),
            app(QuarterlyLinkValidatorService::class),
            app(SpreadsheetWorkbookLoader::class),
        );

        return $submission;
    }

    public function test_all_datasets_uppercase_matched_regions_in_working_files_even_with_invalid_nik(): void
    {
        $mappings = [
            'KELOMPOK_DISULUH' => ['provinsi', 'kab_kota', 'alamat_kecamatan', 'alamat_desa'],
            'MASYARAKAT_DILATIH' => ['provinsi', 'kab_kota'],
            'PESERTA_DIDIK' => ['provinsi', 'kota_kab', 'kecamatan', 'desa_kel'],
        ];
        $values = [' jawa barat ', 'kota Bandung', ' coblong ', 'dago'];
        foreach ($mappings as $dataset => $regionColumns) {
            $columns = QuarterlyTemplateParser::STANDARD_COLUMNS[$dataset];
            $row = $dataset === 'KELOMPOK_DISULUH'
                ? $this->kelompokRow('123', 'Kelompok Uji')
                : array_fill(0, count($columns), '');
            foreach ($regionColumns as $offset => $column) {
                $row[array_search($column, $columns, true)] = $values[$offset];
            }
            $submission = $this->runImport($dataset, [$row]);
            $this->assertSame('failed', $submission->fresh()->import_status);
            $payload = $submission->importRows()->firstOrFail()->payload;
            $result = app(QuarterlyWorkingFileExportService::class)->generate($submission);
            $workbook = IOFactory::load($result['path']);
            try {
                foreach ($regionColumns as $offset => $column) {
                    $expected = mb_strtoupper(trim($values[$offset]), 'UTF-8');
                    $this->assertSame($expected, $payload[$column]);
                    $this->assertSame($expected, $workbook->getActiveSheet()->getCell([
                        array_search($column, $columns, true) + 1,
                        $dataset === 'MASYARAKAT_DILATIH' ? 6 : 7,
                    ])->getValue());
                }
            } finally {
                $workbook->disconnectWorksheets();
                unlink($result['path']);
            }
        }
    }

    public function test_kelompok_validates_full_hierarchy_and_preserves_unmatched_working_values(): void
    {
        DB::table('master_wilayahs')->insert([
            ['provinsi' => 'JAWA TIMUR', 'kab_kota' => 'KOTA SURABAYA', 'kecamatan' => 'GUBENG', 'desa' => 'AIRLANGGA'],
            ['provinsi' => 'JAWA BARAT', 'kab_kota' => 'KOTA BANDUNG', 'kecamatan' => 'SUKASARI', 'desa' => 'GEGERKALONG'],
        ]);
        foreach ([['gubeng', 'airlangga'], ['coblong', 'gegerkalong'], ['', 'dago'], ['coblong', '']] as [$district, $village]) {
            $row = $this->kelompokRow('3201010101010004', 'Kelompok Uji');
            $row[3] = 'jawa barat';
            $row[4] = 'kota bandung';
            $row[17] = $district;
            $row[16] = $village;
            $submission = $this->runImport('KELOMPOK_DISULUH', [$row]);
            $this->assertSame('failed', $submission->fresh()->import_status);
            $this->assertDatabaseCount('quarterly_kelompok_disuluh', 0);
            $payload = $submission->importRows()->firstOrFail()->payload;
            $this->assertSame('JAWA BARAT', $payload['provinsi']);
            $this->assertSame('KOTA BANDUNG', $payload['kab_kota']);
            $this->assertSame($district === 'coblong' ? 'COBLONG' : $district, $payload['alamat_kecamatan']);
            $this->assertSame($village, $payload['alamat_desa']);
            if ($district === '' || $village === '') {
                $this->assertStringContainsString('wilayah wajib diisi', $submission->fresh()->error_message);
            }
        }
    }

    public function test_kelompok_uses_master_for_region_normalization_instead_of_template_references(): void
    {
        $template = $this->template('KELOMPOK_DISULUH');
        foreach (['alamat_kecamatan', 'alamat_desa'] as $column) {
            DB::table('quarterly_template_references')->insert([
                'quarterly_template_id' => $template->getKey(),
                'column_name' => $column,
                'allowed_value' => 'REFERENSI LAMA',
            ]);
        }
        $row = $this->kelompokRow('3201010101010004', 'Kelompok Uji');
        $row[16] = ' dago ';
        $row[17] = ' coblong ';
        $submission = $this->runImport('KELOMPOK_DISULUH', [$row]);
        $this->assertSame('success', $submission->fresh()->import_status);
        $this->assertDatabaseHas('quarterly_kelompok_disuluh', [
            'alamat_kecamatan' => 'COBLONG', 'alamat_desa' => 'DAGO',
        ]);
        $this->assertSame('DAGO', $submission->importRows()->firstOrFail()->payload['alamat_desa']);
    }

    private function template(string $dataset): QuarterlyTemplate
    {
        return QuarterlyTemplate::query()->firstOrCreate(
            ['satker_id' => $this->satker->getKey(), 'nama_data' => $dataset, 'version' => 1],
            ['file_path' => 'templates/test.xlsx', 'is_active' => true, 'uploaded_by' => $this->admin->getKey()],
        );
    }

    /** @param array<int, array<int, string>> $rows */
    private function makeWorkbook(string $dataset, array $rows): string
    {
        $columns = QuarterlyTemplateParser::STANDARD_COLUMNS[$dataset];
        $numberRow = $dataset === 'KELOMPOK_DISULUH' ? 6 : 5;
        $dataStart = $dataset === 'MASYARAKAT_DILATIH' ? 6 : 7;
        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle($dataset);
        $sheet->setCellValue('A1', 'Judul Data');
        $sheet->setCellValue('A2', 'Periode: Triwulan 3 Tahun 2026');

        foreach ($columns as $offset => $column) {
            $sheet->setCellValue([$offset + 1, 4], $column);
            $sheet->setCellValue([$offset + 1, $numberRow], (string) ($offset + 1));
        }
        foreach ($rows as $rowOffset => $values) {
            foreach ($values as $columnOffset => $value) {
                if ($value !== '') {
                    $sheet->setCellValueExplicit([$columnOffset + 1, $dataStart + $rowOffset], $value, DataType::TYPE_STRING);
                }
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'quarterly-import-').'.xlsx';
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        return $path;
    }

    /** @return array<int, string> */
    private function masyarakatRow(string $nik, string $name): array
    {
        $row = array_fill(0, 21, '');
        $row[0] = '1';
        $row[2] = $name;
        $row[3] = $nik;
        $row[10] = 'JAWA BARAT';
        $row[11] = 'KOTA BANDUNG';

        return $row;
    }

    /** @return array<int, string> */
    private function kelompokRow(
        string $nik,
        string $name,
        string $profile = 'https://profil.example.test/kelompok',
        string $pengesahan = 'https://pengesahan.example.test/kelompok',
        string $piagam = 'https://piagam.example.test/kelompok',
    ): array {
        $row = array_fill(0, 24, '');
        $row[0] = '1';
        $row[3] = 'JAWA BARAT';
        $row[4] = 'KOTA BANDUNG';
        $row[5] = $name;
        $row[16] = 'DAGO';
        $row[17] = 'COBLONG';
        $row[7] = $nik;
        $row[21] = $profile;
        $row[22] = $pengesahan;
        $row[23] = $piagam;

        return $row;
    }
}
