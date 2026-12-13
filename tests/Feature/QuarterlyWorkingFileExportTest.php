<?php

namespace Tests\Feature;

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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class QuarterlyWorkingFileExportTest extends TestCase
{
    use RefreshDatabase;

    private Satker $satker;

    private User $admin;

    private User $pusat;

    private QuarterlyTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();

        $this->satker = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->pusat = User::factory()->create([
            'satker_id' => $this->satker->getKey(),
            'role' => 'pusat',
            'is_active' => true,
        ]);

        $this->template = QuarterlyTemplate::query()->create([
            'satker_id' => $this->satker->getKey(),
            'nama_data' => 'KELOMPOK_DISULUH',
            'version' => 1,
            'file_path' => 'templates/test.xlsx',
            'is_active' => true,
            'uploaded_by' => $this->admin->getKey(),
        ]);

        DB::table('master_wilayahs')->insert([
            'provinsi' => 'JAWA BARAT',
            'kab_kota' => 'KOTA BANDUNG',
            'kecamatan' => 'COBLONG',
            'desa' => 'DAGO',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('quarterly_template_references')->insert([
            ['quarterly_template_id' => $this->template->getKey(), 'column_name' => 'kelamin_ketua_kelompok', 'allowed_value' => 'Laki-Laki'],
            ['quarterly_template_id' => $this->template->getKey(), 'column_name' => 'kelamin_ketua_kelompok', 'allowed_value' => 'Perempuan'],
        ]);
    }

    public function test_working_file_contains_every_row_and_only_failed_rows_carry_notes(): void
    {
        $submission = $this->runImport([
            $this->row(['nik' => '5108010507790011', 'links' => $this->links('a')]),
            $this->row(['nik' => '123', 'links' => $this->links('b')]),
        ]);

        $submission->refresh();
        $this->assertSame('failed', $submission->import_status);
        $this->assertSame(1, $submission->failed_rows);
        $this->assertSame(2, $submission->total_rows);

        $result = app(QuarterlyWorkingFileExportService::class)->generate($submission);
        $this->assertSame(2, $result['rows']);

        $sheet = $this->readSheet($result['path']);
        $this->assertSame('KELOMPOK_DISULUH', $sheet->getTitle());
        $this->assertSame('gagal_import', $sheet->getCell('Y4')->getFormattedValue());
        $this->assertSame('8', (string) $sheet->getCell('H6')->getFormattedValue());
        $this->assertSame('', (string) $sheet->getCell('Y7')->getFormattedValue());
        $this->assertStringContainsString(
            'NIK wajib tepat 16 digit angka',
            (string) $sheet->getCell('Y8')->getFormattedValue(),
        );

        @unlink($result['path']);
    }

    public function test_working_file_keeps_nik_as_text(): void
    {
        $submission = $this->runImport([$this->row(['nik' => '5108010507790011', 'kelamin' => 'Entah'])]);

        $this->assertSame('failed', $submission->fresh()->import_status);

        $result = app(QuarterlyWorkingFileExportService::class)->generate($submission);
        $sheet = $this->readSheet($result['path']);

        $this->assertSame('5108010507790011', (string) $sheet->getCell('H7')->getFormattedValue());

        @unlink($result['path']);
    }

    public function test_working_file_can_be_uploaded_back(): void
    {
        $first = $this->runImport([$this->row(['nik' => '123', 'links' => $this->links('a')])]);

        $result = app(QuarterlyWorkingFileExportService::class)->generate($first);
        $storedPath = 'quarterly-uploads/round-trip/wf.xlsx';
        Storage::disk('local')->put($storedPath, file_get_contents($result['path']));
        @unlink($result['path']);

        $second = QuarterlySubmission::query()->create([
            'satker_id' => $this->satker->getKey(),
            'quarterly_template_id' => $this->template->getKey(),
            'nama_data' => 'KELOMPOK_DISULUH',
            'tahun' => 2026,
            'triwulan' => 2,
            'file_path' => $storedPath,
            'import_status' => 'pending',
            'enrichment_status' => 'pending',
            'uploaded_by' => $this->pusat->getKey(),
        ]);

        $this->handleImport($second);

        $second->refresh();
        $this->assertSame('failed', $second->import_status);
        $this->assertStringContainsString('NIK wajib tepat 16 digit angka', (string) $second->error_message);
        $this->assertStringNotContainsString('Nama sheet', (string) $second->error_message);
        $this->assertStringNotContainsString('Baris 3 harus kosong', (string) $second->error_message);
        $this->assertStringNotContainsString('nomor kolom', (string) $second->error_message);
    }

    public function test_corrected_working_file_with_hidden_references_can_be_imported_successfully(): void
    {
        $first = $this->runImport([$this->row(['kelamin' => 'Entah'])]);
        $this->assertSame('failed', $first->fresh()->import_status);
        $result = app(QuarterlyWorkingFileExportService::class)->generate($first);

        try {
            $workbook = IOFactory::load($result['path']);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame('list', $sheet->getDataValidation('I7')->getType());
            $sheet->setCellValueExplicit('I7', 'Perempuan', DataType::TYPE_STRING);
            (new Xlsx($workbook))->save($result['path']);
            $workbook->disconnectWorksheets();

            $storedPath = 'quarterly-uploads/round-trip/corrected.xlsx';
            Storage::disk('local')->put($storedPath, file_get_contents($result['path']));
            $second = $first->replicate();
            $second->fill([
                'file_path' => $storedPath,
                'import_status' => 'pending',
                'error_message' => null,
            ]);
            $second->save();
            $this->handleImport($second);

            $this->assertSame('success', $second->fresh()->import_status);
            $this->assertSame(0, $second->importRows()->count());
        } finally {
            @unlink($result['path']);
        }
    }

    public function test_dropdown_uses_the_submission_template_even_after_another_version_is_active(): void
    {
        $submission = $this->runImport([$this->row(['kelamin' => 'Entah'])]);
        $this->template->update(['is_active' => false]);
        $newTemplate = $this->template->replicate();
        $newTemplate->fill(['version' => 2, 'is_active' => true]);
        $newTemplate->save();
        $newTemplate->references()->create(['column_name' => 'kelamin_ketua_kelompok', 'allowed_value' => 'Referensi baru']);

        $result = app(QuarterlyWorkingFileExportService::class)->generate($submission);

        try {
            $workbook = IOFactory::load($result['path']);
            $source = $workbook->getSheetByName('Referensi');
            $this->assertSame('Laki-Laki', $source->getCell('I1')->getFormattedValue());
            $this->assertSame('Perempuan', $source->getCell('I2')->getFormattedValue());
            $this->assertNull($source->getCell('I3')->getValue());
            $workbook->disconnectWorksheets();
        } finally {
            @unlink($result['path']);
        }
    }

    public function test_staging_rows_are_cleared_after_a_successful_import(): void
    {
        $submission = $this->runImport([$this->row(['nik' => '5108010507790011'])]);

        $this->assertSame('success', $submission->fresh()->import_status);
        $this->assertSame(0, DB::table('quarterly_import_rows')
            ->where('quarterly_submission_id', $submission->getKey())
            ->count());
    }

    public function test_working_file_is_scoped_to_the_owner_satker(): void
    {
        $submission = $this->runImport([$this->row(['nik' => '123'])]);

        $otherSatker = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);
        $otherPusat = User::factory()->create([
            'satker_id' => $otherSatker->getKey(),
            'role' => 'pusat',
            'is_active' => true,
        ]);

        $this->actingAs($otherPusat)
            ->get(route('pusat.quarterly-submissions.working-file', $submission))
            ->assertForbidden();
    }

    public function test_working_file_is_not_available_without_failures(): void
    {
        $submission = $this->runImport([$this->row(['nik' => '5108010507790011'])]);

        $this->assertSame('success', $submission->fresh()->import_status);

        $this->actingAs($this->pusat)
            ->get(route('pusat.quarterly-submissions.working-file', $submission))
            ->assertNotFound();
    }

    public function test_upload_page_links_to_the_working_file(): void
    {
        $submission = $this->runImport([$this->row(['nik' => '123'])]);

        $this->actingAs($this->pusat)
            ->get(route('pusat.quarterly-template.index'))
            ->assertOk()
            ->assertSeeText('1 baris perlu diperbaiki')
            ->assertSee(route('pusat.quarterly-submissions.working-file', $submission), false)
            ->assertSeeText('Unduh berkas kerja (Excel)');
    }

    private function readSheet(string $path): Worksheet
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(false);
        $reader->setMaxLength(512 * 1024 * 1024);

        return $reader->load($path)->getActiveSheet();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<int, string>
     */
    private function row(array $overrides = []): array
    {
        $links = $overrides['links'] ?? $this->links('kelompok');

        $row = array_fill(0, 24, '');
        $row[0] = '1';
        $row[3] = 'JAWA BARAT';
        $row[4] = 'KOTA BANDUNG';
        $row[5] = 'Kelompok Uji';
        $row[16] = 'DAGO';
        $row[17] = 'COBLONG';
        $row[7] = $overrides['nik'] ?? '5108010507790011';
        $row[8] = $overrides['kelamin'] ?? 'Laki-Laki';
        $row[21] = $links[0];
        $row[22] = $links[1];
        $row[23] = $links[2];

        return $row;
    }

    /** @return array<int, string> */
    private function links(string $suffix): array
    {
        return [
            "https://profil.example.test/{$suffix}",
            "https://pengesahan.example.test/{$suffix}",
            "https://piagam.example.test/{$suffix}",
        ];
    }

    /** @param array<int, array<int, string>> $rows */
    private function runImport(array $rows): QuarterlySubmission
    {
        $path = $this->makeWorkbook($rows);
        $storedPath = 'quarterly-uploads/test/'.uniqid('', true).'.xlsx';
        Storage::disk('local')->put($storedPath, file_get_contents($path));
        @unlink($path);

        $submission = QuarterlySubmission::query()->create([
            'satker_id' => $this->satker->getKey(),
            'quarterly_template_id' => $this->template->getKey(),
            'nama_data' => 'KELOMPOK_DISULUH',
            'tahun' => 2026,
            'triwulan' => 3,
            'file_path' => $storedPath,
            'import_status' => 'pending',
            'enrichment_status' => 'pending',
            'uploaded_by' => $this->pusat->getKey(),
        ]);

        $this->handleImport($submission);

        return $submission;
    }

    private function handleImport(QuarterlySubmission $submission): void
    {
        (new ImportQuarterlyExcelJob($submission))->handle(
            app(WilayahValidatorService::class),
            app(QuarterlyLinkValidatorService::class),
            app(SpreadsheetWorkbookLoader::class),
        );
    }

    /** @param array<int, array<int, string>> $rows */
    private function makeWorkbook(array $rows): string
    {
        $columns = QuarterlyTemplateParser::STANDARD_COLUMNS['KELOMPOK_DISULUH'];
        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('KELOMPOK_DISULUH');
        $sheet->setCellValue('A1', 'Judul Data');
        $sheet->setCellValue('A2', 'Periode: Triwulan 3 Tahun 2026');

        foreach ($columns as $offset => $column) {
            $sheet->setCellValue([$offset + 1, 4], $column);
            $sheet->setCellValue([$offset + 1, 6], (string) ($offset + 1));
        }

        foreach ($rows as $rowOffset => $values) {
            foreach ($values as $columnOffset => $value) {
                if ($value !== '') {
                    $sheet->setCellValueExplicit([$columnOffset + 1, 7 + $rowOffset], $value, DataType::TYPE_STRING);
                }
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'quarterly-working-').'.xlsx';
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        return $path;
    }
}
