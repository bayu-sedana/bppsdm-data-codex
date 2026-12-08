<?php

namespace Tests\Feature;

use App\Models\MonthlyCell;
use App\Models\MonthlyRow;
use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplate;
use App\Models\MonthlyTemplateColumn;
use App\Models\MonthlyTemplateSheet;
use App\Models\Satker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MonthlyDataViewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $viewer;

    private User $pusatA;

    private User $pusatB;

    private MonthlySubmission $submissionA;

    private MonthlySubmission $submissionB;

    private MonthlyTemplateSheet $sheetA;

    private MonthlyTemplateSheet $sheetB;

    protected function setUp(): void
    {
        parent::setUp();

        $satkerA = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);
        $satkerB = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->pusatA = User::factory()->create(['role' => 'pusat', 'satker_id' => $satkerA->id, 'is_active' => true]);
        $this->pusatB = User::factory()->create(['role' => 'pusat', 'satker_id' => $satkerB->id, 'is_active' => true]);

        [$this->submissionA, $this->sheetA] = $this->createMonthlyData(
            $satkerA,
            $this->pusatA,
            2026,
            10,
            ['JAWA BARAT', '00123'],
        );
        [$this->submissionB, $this->sheetB] = $this->createMonthlyData(
            $satkerB,
            $this->pusatB,
            2026,
            11,
            ['JAWA TIMUR', '999'],
        );
    }

    public function test_admin_and_viewer_can_browse_all_satkers(): void
    {
        foreach ([$this->admin, $this->viewer] as $user) {
            $this->actingAs($user)->get(route('monthly-data.index', [
                'satker_id' => $this->submissionA->satker_id,
                'tahun' => 2026,
                'bulan' => 10,
                'sheet_id' => $this->sheetA->id,
            ]))
                ->assertOk()
                ->assertSee('PUSLUH')
                ->assertSee('PUSLAT')
                ->assertSee('Jumlah menurut wilayah')
                ->assertSee('Tampilkan tabel')
                ->assertSee('Export ke Excel')
                ->assertSee('Provinsi')
                ->assertSee('JAWA BARAT')
                ->assertDontSee('>Baris<')
                ->assertDontSee('>DATA_01<')
                ->assertSee('00123');
        }
    }

    public function test_pusat_can_only_browse_its_own_satker(): void
    {
        $this->actingAs($this->pusatA)->get(route('monthly-data.index'))
            ->assertOk()
            ->assertSee('JAWA BARAT')
            ->assertDontSee('JAWA TIMUR')
            ->assertDontSee('PUSLAT');

        $this->actingAs($this->pusatA)->get(route('monthly-data.index', [
            'satker_id' => $this->submissionB->satker_id,
            'tahun' => 2026,
            'bulan' => 11,
        ]))->assertForbidden();
    }

    public function test_period_options_are_loaded_by_satker_and_year(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('monthly-data.options', ['satker_id' => $this->submissionA->satker_id]))
            ->assertOk()
            ->assertJsonPath('years', [2026])
            ->assertJsonPath('months', []);

        $this->actingAs($this->admin)
            ->getJson(route('monthly-data.options', ['satker_id' => $this->submissionA->satker_id, 'tahun' => 2026]))
            ->assertOk()
            ->assertJsonPath('years', [2026])
            ->assertJsonPath('months', [10]);

        $this->actingAs($this->pusatA)
            ->getJson(route('monthly-data.options', ['satker_id' => $this->submissionB->satker_id]))
            ->assertForbidden();
    }

    public function test_excel_export_reconstructs_historical_headers_and_values(): void
    {
        $response = $this->actingAs($this->admin)->get(route('monthly-data.export', [
            'satker_id' => $this->submissionA->satker_id,
            'tahun' => 2026,
            'bulan' => 10,
            'sheet_id' => $this->sheetA->id,
        ]));

        $response->assertOk()->assertDownload('PRADATA-MQ-Bulanan-PUSLUH-2026-10-DATA_01.xlsx');

        $path = $response->baseResponse->getFile()->getPathname();
        $workbook = IOFactory::load($path);
        $sheet = $workbook->getActiveSheet();

        $this->assertSame('Jumlah menurut wilayah', $sheet->getCell('A1')->getValue());
        $this->assertSame('Periode: 2026-10', $sheet->getCell('A2')->getValue());
        $this->assertSame('Provinsi', $sheet->getCell('A4')->getValue());
        $this->assertSame('Jumlah', $sheet->getCell('B4')->getValue());
        $this->assertSame('JAWA BARAT', $sheet->getCell('A5')->getValue());
        $this->assertSame('00123', $sheet->getCell('B5')->getValue());
        $this->assertSame('A5', $sheet->getFreezePane());
        $this->assertSame('A4:B5', $sheet->getAutoFilter()->getRange());
        $workbook->disconnectWorksheets();
    }

    public function test_viewer_can_export_and_pusat_cannot_export_another_satker(): void
    {
        $parameters = [
            'satker_id' => $this->submissionA->satker_id,
            'tahun' => 2026,
            'bulan' => 10,
            'sheet_id' => $this->sheetA->id,
        ];

        $this->actingAs($this->viewer)->get(route('monthly-data.export', $parameters))
            ->assertOk()
            ->assertDownload();

        $this->actingAs($this->pusatA)->get(route('monthly-data.export', $parameters))
            ->assertOk()
            ->assertDownload();

        $this->actingAs($this->pusatA)->get(route('monthly-data.export', [
            'satker_id' => $this->submissionB->satker_id,
            'tahun' => 2026,
            'bulan' => 11,
            'sheet_id' => $this->sheetB->id,
        ]))->assertForbidden();
    }

    /**
     * @param  array{0: string, 1: string}  $values
     * @return array{MonthlySubmission, MonthlyTemplateSheet}
     */
    private function createMonthlyData(Satker $satker, User $uploader, int $year, int $month, array $values): array
    {
        $template = MonthlyTemplate::query()->create([
            'satker_id' => $satker->id,
            'version' => 1,
            'file_path' => "templates/{$satker->kode}.xlsx",
            'is_active' => true,
            'uploaded_by' => $this->admin->id,
        ]);
        $sheet = MonthlyTemplateSheet::query()->create([
            'monthly_template_id' => $template->id,
            'sheet_index' => 1,
            'sheet_name' => 'DATA_01',
            'title_row_1' => 'Jumlah menurut wilayah',
        ]);
        $province = MonthlyTemplateColumn::query()->create([
            'monthly_template_sheet_id' => $sheet->id,
            'column_index' => 1,
            'column_name' => 'Provinsi',
            'wilayah_level' => 'provinsi',
            'has_source_reference' => false,
        ]);
        $amount = MonthlyTemplateColumn::query()->create([
            'monthly_template_sheet_id' => $sheet->id,
            'column_index' => 2,
            'column_name' => 'Jumlah',
            'wilayah_level' => 'none',
            'has_source_reference' => false,
        ]);
        $submission = MonthlySubmission::query()->create([
            'satker_id' => $satker->id,
            'monthly_template_id' => $template->id,
            'tahun' => $year,
            'bulan' => $month,
            'status' => 'success',
            'total_rows' => 1,
            'processed_rows' => 1,
            'uploaded_by' => $uploader->id,
        ]);
        $row = MonthlyRow::query()->create([
            'monthly_submission_id' => $submission->id,
            'monthly_template_sheet_id' => $sheet->id,
            'row_number' => 5,
        ]);
        MonthlyCell::query()->insert([
            ['monthly_row_id' => $row->id, 'monthly_template_column_id' => $province->id, 'cell_value' => $values[0]],
            ['monthly_row_id' => $row->id, 'monthly_template_column_id' => $amount->id, 'cell_value' => $values[1]],
        ]);

        return [$submission, $sheet];
    }
}
