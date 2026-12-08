<?php

namespace Tests\Feature;

use App\Models\KusukaNikCache;
use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Models\Satker;
use App\Models\User;
use App\Services\QuarterlyDataExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;
use ZipArchive;

class QuarterlyDataViewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $viewer;

    private User $pusatA;

    private User $pusatB;

    private QuarterlySubmission $submissionA;

    private QuarterlySubmission $submissionB;

    protected function setUp(): void
    {
        parent::setUp();

        $satkerA = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);
        $satkerB = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->pusatA = User::factory()->create(['role' => 'pusat', 'satker_id' => $satkerA->id, 'is_active' => true]);
        $this->pusatB = User::factory()->create(['role' => 'pusat', 'satker_id' => $satkerB->id, 'is_active' => true]);

        $this->submissionA = $this->createSubmission($satkerA, $this->pusatA, 'MASYARAKAT_DILATIH', 2026, 3);
        DB::table('quarterly_masyarakat_dilatih')->insert([
            [
                'quarterly_submission_id' => $this->submissionA->id,
                'no' => '1', 'nama' => 'Budi Latih', 'nik' => '3201010101010001',
                'provinsi' => 'JAWA BARAT', 'kab_kota' => 'KOTA BANDUNG',
                'link_sertifikat' => 'https://drive.google.com/file/d/sertifikat-budi/view?usp=sharing',
            ],
            [
                'quarterly_submission_id' => $this->submissionA->id,
                'no' => '2', 'nama' => 'Siti Latih', 'nik' => '3201010101010002',
                'provinsi' => 'JAWA TENGAH', 'kab_kota' => 'KOTA SEMARANG',
            ],
        ]);
        KusukaNikCache::query()->create([
            'nik' => '3201010101010001',
            'kusuka_status_pencarian' => 'FOUND',
            'kusuka_no_kusuka' => 'KUSUKA-001',
            'kusuka_nama_pelaku_kp' => 'Budi KUSUKA',
            'kusuka_jenis_pelaku_kp' => 'PERORANGAN',
            'kusuka_profesi_utama_text' => 'NELAYAN',
            'kusuka_prov_text' => 'JAWA BARAT',
            'kusuka_kab_text' => 'KOTA BANDUNG',
            'kusuka_bentuk_bu_text' => 'PERORANGAN',
            'kusuka_status_text' => 'AKTIF',
            'kusuka_desil_nasional' => '4',
        ]);
        KusukaNikCache::query()->create([
            'nik' => '3201010101010002',
            'kusuka_status_pencarian' => 'NOT_FOUND',
        ]);

        $this->submissionB = $this->createSubmission($satkerB, $this->pusatB, 'KELOMPOK_DISULUH', 2026, 4);
        DB::table('quarterly_kelompok_disuluh')->insert([
            'quarterly_submission_id' => $this->submissionB->id,
            'no' => '1', 'nama_kelompok' => 'Kelompok Mina',
            'nik_ketua_kelompok' => '3201010101010003',
        ]);
    }

    public function test_admin_can_browse_flat_data_without_kusuka_status_filter(): void
    {
        $parameters = [
            'satker_id' => $this->submissionA->satker_id,
            'tahun' => 2026,
            'triwulan' => 3,
        ];

        $this->actingAs($this->admin)->get(route('quarterly-data.index', $parameters))
            ->assertOk()
            ->assertSee('PUSLAT')
            ->assertSee('PUSLUH')
            ->assertSee('Budi Latih')
            ->assertSee('Siti Latih')
            ->assertSee('KUSUKA-001')
            ->assertSee('KUSUKA Status Pencarian')
            ->assertSee('https://drive.google.com/...')
            ->assertSee('Reset filter')
            ->assertDontSee('Status KUSUKA');
    }

    public function test_quarterly_options_are_loaded_by_satker_then_year(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('quarterly-data.options', ['satker_id' => $this->submissionA->satker_id]))
            ->assertOk()
            ->assertJsonPath('years', [2026])
            ->assertJsonPath('quarters', []);

        $this->actingAs($this->admin)
            ->getJson(route('quarterly-data.options', [
                'satker_id' => $this->submissionA->satker_id,
                'tahun' => 2026,
            ]))
            ->assertOk()
            ->assertJsonPath('years', [2026])
            ->assertJsonPath('quarters', [3]);

        $this->actingAs($this->pusatA)
            ->getJson(route('quarterly-data.options', ['satker_id' => $this->submissionB->satker_id]))
            ->assertForbidden();
    }

    public function test_pusat_is_scoped_to_its_satker_and_viewer_is_forbidden(): void
    {
        $this->actingAs($this->pusatA)->get(route('quarterly-data.index'))
            ->assertOk()
            ->assertSee('Budi Latih')
            ->assertDontSee('Kelompok Mina')
            ->assertDontSee('PUSLUH');

        $this->actingAs($this->pusatA)->get(route('quarterly-data.index', [
            'satker_id' => $this->submissionB->satker_id,
            'tahun' => 2026,
            'triwulan' => 4,
        ]))->assertForbidden();

        $this->actingAs($this->viewer)->get(route('quarterly-data.index'))->assertForbidden();
        $this->actingAs($this->viewer)->get(route('quarterly-data.export', [
            'satker_id' => $this->submissionA->satker_id,
            'tahun' => 2026,
            'triwulan' => 3,
        ]))->assertForbidden();
    }

    public function test_excel_export_contains_original_and_flat_kusuka_columns(): void
    {
        $response = $this->actingAs($this->admin)->get(route('quarterly-data.export', [
            'satker_id' => $this->submissionA->satker_id,
            'tahun' => 2026,
            'triwulan' => 3,
        ]));

        $response->assertOk()->assertDownload('PRADATA-MQ-Triwulanan-PUSLAT-2026-TW3-MASYARAKAT_DILATIH.xlsx');
        $path = $response->baseResponse->getFile()->getPathname();
        $workbook = IOFactory::load($path);
        $sheet = $workbook->getActiveSheet();

        $this->assertSame('Masyarakat Dilatih', $sheet->getCell('A1')->getFormattedValue());
        $this->assertSame('PUSLAT, Tahun 2026 Triwulan 3', $sheet->getCell('A2')->getFormattedValue());
        $this->assertSame('NIK', $sheet->getCell('D4')->getFormattedValue());
        $this->assertSame('KUSUKA Status Pencarian', $sheet->getCell('V4')->getFormattedValue());
        $this->assertSame('3201010101010001', $sheet->getCell('D5')->getFormattedValue());
        $this->assertSame('FOUND', $sheet->getCell('V5')->getFormattedValue());
        $this->assertSame('KUSUKA-001', $sheet->getCell('W5')->getFormattedValue());
        $this->assertSame(6, $sheet->getHighestRow());
        $this->assertSame('A5', $sheet->getFreezePane());
        $workbook->disconnectWorksheets();
    }

    public function test_pusat_cannot_export_another_satker(): void
    {
        $this->actingAs($this->pusatA)->get(route('quarterly-data.export', [
            'satker_id' => $this->submissionA->satker_id,
            'tahun' => 2026,
            'triwulan' => 3,
        ]))->assertOk()->assertDownload();

        $this->actingAs($this->pusatA)->get(route('quarterly-data.export', [
            'satker_id' => $this->submissionB->satker_id,
            'tahun' => 2026,
            'triwulan' => 4,
        ]))->assertForbidden();
    }

    public function test_chunked_export_handles_more_than_40000_rows(): void
    {
        $remaining = 40049;
        $next = 10;
        while ($remaining > 0) {
            $size = min(1000, $remaining);
            $rows = [];
            for ($offset = 0; $offset < $size; $offset++) {
                $rows[] = [
                    'quarterly_submission_id' => $this->submissionA->id,
                    'no' => (string) ($next + $offset),
                    'nama' => 'Peserta '.($next + $offset),
                    'nik' => str_pad((string) (3300000000000000 + $next + $offset), 16, '0', STR_PAD_LEFT),
                ];
            }
            DB::table('quarterly_masyarakat_dilatih')->insert($rows);
            $remaining -= $size;
            $next += $size;
        }

        $result = app(QuarterlyDataExportService::class)->generate($this->submissionA->load('satker'));
        $this->assertSame(40051, $result['rows']);
        $this->assertFileExists($result['path']);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($result['path']) === true);
        $worksheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $this->assertIsString($worksheet);
        $this->assertStringContainsString('ref="A4:AE40055"', $worksheet);

        @unlink($result['path']);
    }

    private function createSubmission(
        Satker $satker,
        User $uploader,
        string $dataset,
        int $year,
        int $quarter,
    ): QuarterlySubmission {
        $template = QuarterlyTemplate::query()->create([
            'satker_id' => $satker->id,
            'nama_data' => $dataset,
            'version' => 1,
            'file_path' => "templates/{$dataset}.xlsx",
            'is_active' => true,
            'uploaded_by' => $this->admin->id,
        ]);

        return QuarterlySubmission::query()->create([
            'satker_id' => $satker->id,
            'quarterly_template_id' => $template->id,
            'nama_data' => $dataset,
            'tahun' => $year,
            'triwulan' => $quarter,
            'import_status' => 'success',
            'enrichment_status' => 'completed',
            'total_rows' => 2,
            'processed_rows' => 2,
            'uploaded_by' => $uploader->id,
        ]);
    }
}
