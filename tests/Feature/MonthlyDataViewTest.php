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
        $this->assertSame('B5', $sheet->getFreezePane());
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

    public function test_pivot_groups_headers_and_marks_duplicates_in_web_and_excel(): void
    {
        $this->replaceSheetData(['Provinsi', 'Status', 'Jenis Kelamin', 'Jumlah'], [
            ['ACEH', 'PNS', 'Laki-laki', '00123'],
            ['BALI', 'PPPK', 'Laki-laki', '4'],
            ['ACEH', 'PNS', 'Perempuan', '7'],
            ['ACEH', 'PPPK', 'Laki-laki', '9'],
            ['ACEH', 'PNS', 'Perempuan', '7'],
            ['BALI', 'PNS', 'Laki-laki', ''],
        ]);
        $parameters = $this->parameters();
        $response = $this->actingAs($this->admin)->get(route('monthly-data.index', $parameters));
        $response->assertOk()->assertSee('rowspan="2"', false)->assertSee('colspan="2"', false)
            ->assertSee('Duplikat')->assertSee('baris 7, 9')->assertSee('00123');
        $pivot = $response->viewData('pivot');
        $this->assertSame([['label' => 'PNS', 'span' => 2], ['label' => 'PPPK', 'span' => 1]], $pivot['headers'][0]);
        $this->assertSame(['00123', 'Duplikat', '9'], $pivot['rows'][0]['cells']);
        $this->assertSame(['0', '0', '4'], $pivot['rows'][1]['cells']);

        $download = $this->get(route('monthly-data.export', $parameters))->assertOk();
        $path = $download->baseResponse->getFile()->getPathname();
        $workbook = IOFactory::load($path);
        try {
            $sheet = $workbook->getSheet(0);
            $this->assertContains('A4:A5', $sheet->getMergeCells());
            $this->assertContains('B4:C4', $sheet->getMergeCells());
            $this->assertSame('B6', $sheet->getFreezePane());
            $this->assertSame('', $sheet->getAutoFilter()->getRange());
            $this->assertSame('00123', $sheet->getCell('B6')->getValue());
            $this->assertSame('Duplikat', $sheet->getCell('C6')->getValue());
            $this->assertSame('0', $sheet->getCell('C7')->getValue());
            $this->assertSame('7, 9', $workbook->getSheetByName('Keterangan')->getCell('C4')->getValue());
        } finally {
            $workbook->disconnectWorksheets();
            unlink($path);
        }
    }

    public function test_pivot_paginates_grouped_rows_and_detects_duplicates_after_fifty_source_rows(): void
    {
        $data = [];
        for ($index = 0; $index < 51; $index++) {
            $data[] = ['Provinsi '.$index, 'PNS', (string) $index];
        }
        $data[] = ['Provinsi 0', 'PNS', '99'];
        $this->replaceSheetData(['Provinsi', 'Status', 'Jumlah'], $data);
        $response = $this->actingAs($this->viewer)->get(route('monthly-data.index', $this->parameters()));
        $response->assertOk()->assertSee('baris 5, 56');
        $this->assertSame(51, $response->viewData('rows')->total());
        $this->assertCount(50, $response->viewData('rows')->items());
        $this->assertSame('Duplikat', $response->viewData('rows')->items()[0]['cells'][0]);
        $pageTwo = $this->get(route('monthly-data.index', [...$this->parameters(), 'page' => 2]))->assertOk();
        $this->assertSame([['label' => 'Provinsi 50', 'cells' => ['50']]], $pageTwo->viewData('rows')->items());

        $download = $this->get(route('monthly-data.export', $this->parameters()))->assertOk();
        $path = $download->baseResponse->getFile()->getPathname();
        $workbook = IOFactory::load($path);
        try {
            $this->assertSame('Provinsi 50', $workbook->getSheet(0)->getCell('A55')->getValue());
        } finally {
            $workbook->disconnectWorksheets();
            unlink($path);
        }
    }

    public function test_two_column_duplicates_and_empty_sheet(): void
    {
        $this->replaceSheetData(['Provinsi', 'Jumlah'], [['ACEH', '1'], ['ACEH', '1'], ['BALI', '0']]);
        $response = $this->actingAs($this->admin)->get(route('monthly-data.index', $this->parameters()))->assertOk();
        $this->assertSame([['label' => 'ACEH', 'cells' => ['Duplikat']], ['label' => 'BALI', 'cells' => ['0']]], $response->viewData('pivot')['rows']);
        $this->replaceSheetData(['Provinsi', 'Status', 'Jumlah'], []);
        $this->get(route('monthly-data.index', $this->parameters()))->assertOk()->assertSee('Tabel ini tidak memiliki baris data.');
        $download = $this->get(route('monthly-data.export', $this->parameters()))->assertOk();
        $path = $download->baseResponse->getFile()->getPathname();
        $workbook = IOFactory::load($path);
        try {
            $this->assertSame(4, $workbook->getSheet(0)->getHighestDataRow());
        } finally {
            $workbook->disconnectWorksheets();
            unlink($path);
        }
    }

    public function test_three_header_levels_preserve_parent_groups_and_literal_text(): void
    {
        $this->replaceSheetData(['Provinsi', 'Status', 'Pendidikan', 'Kelamin', 'Jumlah'], [
            ['=1+1', 'PNS', 'S1', 'L', '=2+3'],
            ['ACEH', 'PPPK', 'S1', 'L', '3'],
            ['BALI', 'PNS', 'S2', 'P', '4'],
            ['BALI', 'PNS', 'S1', 'P', '5'],
        ]);
        $response = $this->actingAs($this->admin)->get(route('monthly-data.index', $this->parameters()))->assertOk();
        $pivot = $response->viewData('pivot');
        $this->assertSame(3, $pivot['depth']);
        $this->assertSame([3, 1], array_column($pivot['headers'][0], 'span'));
        $this->assertSame([2, 1, 1], array_column($pivot['headers'][1], 'span'));
        $this->assertSame(['=2+3', '0', '0', '0'], $pivot['rows'][0]['cells']);
        $download = $this->get(route('monthly-data.export', $this->parameters()))->assertOk();
        $path = $download->baseResponse->getFile()->getPathname();
        $workbook = IOFactory::load($path);
        try {
            $sheet = $workbook->getSheet(0);
            $this->assertContains('A4:A6', $sheet->getMergeCells());
            $this->assertContains('B4:D4', $sheet->getMergeCells());
            $this->assertContains('B5:C5', $sheet->getMergeCells());
            $this->assertSame('s', $sheet->getCell('A7')->getDataType());
            $this->assertSame('s', $sheet->getCell('B7')->getDataType());
            $this->assertSame('=2+3', $sheet->getCell('B7')->getValue());
        } finally {
            $workbook->disconnectWorksheets();
            unlink($path);
        }
    }

    private function parameters(): array
    {
        return [
            'satker_id' => $this->submissionA->satker_id,
            'tahun' => 2026,
            'bulan' => 10,
            'sheet_id' => $this->sheetA->id,
        ];
    }

    private function replaceSheetData(array $headers, array $data): void
    {
        $this->submissionA->rows()->delete();
        $this->sheetA->columns()->delete();
        $columns = [];
        foreach ($headers as $index => $header) {
            $columns[] = $this->sheetA->columns()->create([
                'column_index' => $index + 1,
                'column_name' => $header,
                'wilayah_level' => 'none',
                'has_source_reference' => false,
            ]);
        }
        foreach ($data as $index => $values) {
            $row = $this->submissionA->rows()->create([
                'monthly_template_sheet_id' => $this->sheetA->id,
                'row_number' => $index + 5,
            ]);
            foreach ($values as $offset => $value) {
                $row->cells()->create(['monthly_template_column_id' => $columns[$offset]->id, 'cell_value' => $value]);
            }
        }
        $this->sheetA->unsetRelation('columns');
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
