<?php

namespace Tests\Feature;

use App\Jobs\EnrichKusukaNikJob;
use App\Jobs\ImportQuarterlyExcelJob;
use App\Models\ApiClient;
use App\Models\QuarterlySubmission;
use App\Models\Satker;
use App\Models\User;
use App\Services\KusukaApiService;
use App\Services\QuarterlyLinkValidatorService;
use App\Services\SpreadsheetWorkbookLoader;
use App\Services\WilayahValidatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class QuarterlyEndToEndTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_quarterly_flow_from_template_to_outbound_api(): void
    {
        Storage::fake('local');
        Queue::fake();
        RateLimiter::clear(EnrichKusukaNikJob::RATE_LIMIT_KEY);
        config([
            'services.kusuka.base_url' => 'https://portaldata.kkp.go.id',
            'services.kusuka.username' => 'api-user',
            'services.kusuka.password' => 'api-secret',
            'outbound_api.jwt_secret' => str_repeat('e', 32),
            'outbound_api.jwt_issuer' => 'https://pradata.test',
        ]);
        app(KusukaApiService::class)->forgetToken();

        $satker = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $pusat = User::factory()->create([
            'satker_id' => $satker->id,
            'role' => 'pusat',
            'is_active' => true,
        ]);
        DB::table('master_wilayahs')->insert([
            'provinsi' => 'JAWA BARAT',
            'kab_kota' => 'KOTA BANDUNG',
            'kecamatan' => 'COBLONG',
            'desa' => 'DAGO',
        ]);

        $templatePath = $this->makeTemplateWorkbook();
        $dataPath = null;
        $downloadPath = null;
        $exportPath = null;

        try {
            $this->actingAs($admin)->post(route('admin.templates.quarterly.store'), [
                'satker_id' => $satker->id,
                'template_file' => $this->uploadedFile($templatePath, 'template-masyarakat.xlsx'),
            ])->assertRedirect(route('admin.templates.quarterly.index'));

            $this->assertDatabaseHas('quarterly_templates', [
                'satker_id' => $satker->id,
                'nama_data' => 'MASYARAKAT_DILATIH',
                'version' => 1,
                'is_active' => true,
            ]);

            $download = $this->actingAs($pusat)->get(route('pusat.quarterly-template.download', [
                'tahun' => 2026,
                'triwulan' => 4,
            ]));
            $download->assertOk()->assertDownload('PRADATA-MQ-PUSLAT-MASYARAKAT_DILATIH-2026-TW4.xlsx');
            $downloadPath = $download->baseResponse->getFile()->getPathname();
            $dataPath = $this->fillDownloadedTemplate($downloadPath);

            $this->actingAs($pusat)->post(route('pusat.quarterly-submissions.store'), [
                'tahun' => 2026,
                'triwulan' => 4,
                'file' => $this->uploadedFile($dataPath, 'data-triwulan-4.xlsx'),
            ])->assertRedirect(route('pusat.quarterly-template.index'));

            $submission = QuarterlySubmission::query()->firstOrFail();
            $this->assertSame('pending', $submission->import_status);
            Queue::assertPushedOn('excel-imports', ImportQuarterlyExcelJob::class);

            (new ImportQuarterlyExcelJob($submission))->handle(
                app(WilayahValidatorService::class),
                app(QuarterlyLinkValidatorService::class),
                app(SpreadsheetWorkbookLoader::class),
            );
            $submission->refresh();
            $this->assertSame('success', $submission->import_status);
            $this->assertSame(1, $submission->total_rows);
            Queue::assertPushedOn('kusuka-enrichment', EnrichKusukaNikJob::class);

            Http::fake([
                '*/api/auth/login' => Http::response([
                    'data' => ['token' => 'jwt-kusuka', 'expired' => now()->addHour()->timestamp],
                ]),
                '*/api/kusuka/list_desil_bppsdmkp*' => Http::response(['data' => [[
                    'no_kusuka' => 'KUSUKA-001',
                    'nama_pelaku_kp' => 'Budi Santoso',
                    'jenis_pelaku_kp' => 'usaha',
                    'profesi_utama_text' => 'Budidaya Ikan',
                    'prov_text' => 'JAWA BARAT',
                    'kab_text' => 'KOTA BANDUNG',
                    'status_text' => 'Valid',
                    'desil_nasional' => '4',
                ]]]),
            ]);

            (new EnrichKusukaNikJob($submission))->handle(app(KusukaApiService::class));
            $this->assertSame('completed', $submission->fresh()->enrichment_status);
            $this->assertDatabaseHas('kusuka_nik_caches', [
                'nik' => '3201010101010001',
                'kusuka_status_pencarian' => 'FOUND',
                'kusuka_no_kusuka' => 'KUSUKA-001',
            ]);

            $filters = ['satker_id' => $satker->id, 'tahun' => 2026, 'triwulan' => 4];
            $this->actingAs($admin)->get(route('quarterly-data.index', $filters))
                ->assertOk()
                ->assertSee('Budi Santoso')
                ->assertSee('KUSUKA-001');

            $export = $this->actingAs($admin)->get(route('quarterly-data.export', $filters));
            $export->assertOk()->assertDownload(
                'PRADATA-MQ-Triwulanan-PUSLAT-2026-TW4-MASYARAKAT_DILATIH.xlsx',
            );
            $exportPath = $export->baseResponse->getFile()->getPathname();
            $exportWorkbook = IOFactory::load($exportPath);
            $this->assertSame('Budi Santoso', $exportWorkbook->getActiveSheet()->getCell('C5')->getFormattedValue());
            $this->assertSame('FOUND', $exportWorkbook->getActiveSheet()->getCell('V5')->getFormattedValue());
            $this->assertSame('KUSUKA-001', $exportWorkbook->getActiveSheet()->getCell('W5')->getFormattedValue());
            $exportWorkbook->disconnectWorksheets();

            ApiClient::query()->create([
                'client_name' => 'Sistem Eksternal E2E',
                'username' => 'e2e-client',
                'password' => 'e2e-password-aman',
                'is_active' => true,
            ]);
            $login = $this->postJson('/api/auth/login', [
                'username' => 'e2e-client',
                'password' => 'e2e-password-aman',
            ])->assertOk();
            $token = $login->json('data.token');

            $this->withToken($token)->getJson('/api/v1/triwulan/available?tahun=2026')
                ->assertOk()
                ->assertJsonPath('data.0.nama_data', 'MASYARAKAT_DILATIH')
                ->assertJsonPath('data.0.total_rows', 1)
                ->assertJsonPath('data.0.enriched_rows', 1);

            $this->withToken($token)->getJson(
                '/api/v1/triwulan/data?nama_data=MASYARAKAT_DILATIH&triwulan=4&tahun=2026&page=1&limit=100',
            )->assertOk()
                ->assertJsonPath('meta.total_data', 1)
                ->assertJsonPath('data.0.nama', 'Budi Santoso')
                ->assertJsonPath('data.0.kusuka_status_pencarian', 'FOUND')
                ->assertJsonPath('data.0.kusuka_no_kusuka', 'KUSUKA-001');
        } finally {
            foreach ([$templatePath, $dataPath, $downloadPath, $exportPath] as $path) {
                if (is_string($path) && is_file($path)) {
                    @unlink($path);
                }
            }
        }
    }

    private function makeTemplateWorkbook(): string
    {
        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('MASYARAKAT_DILATIH');
        $sheet->setCellValue('A1', 'Masyarakat yang dilatih');
        $sheet->setCellValue('A2', 'Periode: Triwulan 1 Tahun 2026');

        foreach (range(1, 21) as $column) {
            $sheet->setCellValue([$column, 4], 'Kolom '.$column);
            $sheet->setCellValue([$column, 5], $column);
        }
        $sheet->setCellValue('W4', 'Jenis Kelamin');
        $sheet->setCellValue('W5', 7);
        $sheet->setCellValue('W6', 'Laki-Laki');
        $sheet->setCellValue('W7', 'Perempuan');

        return $this->saveWorkbook($workbook, 'pradata-e2e-template-');
    }

    private function fillDownloadedTemplate(string $path): string
    {
        $workbook = IOFactory::load($path);
        $sheet = $workbook->getActiveSheet();
        $sheet->setCellValueExplicit('A6', '1', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('C6', 'Budi Santoso', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('D6', '3201010101010001', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('G6', 'Laki-Laki', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('K6', 'JAWA BARAT', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('L6', 'KOTA BANDUNG', DataType::TYPE_STRING);

        return $this->saveWorkbook($workbook, 'pradata-e2e-data-');
    }

    private function saveWorkbook(Spreadsheet $workbook, string $prefix): string
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), $prefix);
        $path = $temporaryPath.'.xlsx';
        @unlink($temporaryPath);
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        return $path;
    }

    private function uploadedFile(string $path, string $name): UploadedFile
    {
        return new UploadedFile(
            $path,
            $name,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }
}
