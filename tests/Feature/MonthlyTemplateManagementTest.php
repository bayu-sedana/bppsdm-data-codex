<?php

namespace Tests\Feature;

use App\Models\MonthlyTemplate;
use App\Models\Satker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MonthlyTemplateManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_parse_and_activate_new_monthly_template_version(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $satker = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);
        $path = $this->makeWorkbook(sourceCode: 'PUSLUH');

        try {
            $this->actingAs($admin)->post(route('admin.templates.monthly.store'), [
                'satker_id' => $satker->id,
                'template_file' => $this->uploadedFile($path),
            ])->assertRedirect(route('admin.templates.monthly.index'))->assertSessionHas('success');

            $template = MonthlyTemplate::query()->with('sheets.columns.references')->firstOrFail();
            $this->assertSame(1, $template->version);
            $this->assertTrue($template->is_active);
            $this->assertCount(2, $template->sheets);
            $this->assertSame([2, 3], $template->sheets->pluck('sheet_index')->all());
            $this->assertSame(['TEST_01', 'TEST_02'], $template->sheets->pluck('sheet_name')->all());

            $province = $template->sheets[0]->columns->firstWhere('column_name', 'Provinsi');
            $this->assertSame('provinsi', $province->wilayah_level);
            $this->assertTrue($province->has_source_reference);
            $this->assertSame(['ACEH', 'BALI'], $province->references->pluck('allowed_value')->all());

            $total = $template->sheets[0]->columns->firstWhere('column_name', 'Jumlah');
            $this->assertSame('none', $total->wilayah_level);
            $this->assertFalse($total->has_source_reference);
            Storage::disk('local')->assertExists('monthly-templates/PUSLUH/v1.xlsx');

            $this->actingAs($admin)->post(route('admin.templates.monthly.store'), [
                'satker_id' => $satker->id,
                'template_file' => $this->uploadedFile($path),
            ])->assertRedirect(route('admin.templates.monthly.index'));

            $this->assertDatabaseHas('monthly_templates', ['satker_id' => $satker->id, 'version' => 1, 'is_active' => false]);
            $this->assertDatabaseHas('monthly_templates', ['satker_id' => $satker->id, 'version' => 2, 'is_active' => true]);
            Storage::disk('local')->assertExists('monthly-templates/PUSLUH/v2.xlsx');
        } finally {
            @unlink($path);
        }
    }

    public function test_upload_is_rejected_when_separator_is_not_exactly_one_blank_column(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $satker = Satker::query()->create(['kode' => 'PUSDIK', 'nama' => 'Pusat Pendidikan']);
        $path = $this->makeWorkbook(invalidSeparator: true, sourceCode: 'PUSDIK');

        try {
            $this->actingAs($admin)->post(route('admin.templates.monthly.store'), [
                'satker_id' => $satker->id,
                'template_file' => $this->uploadedFile($path),
            ])->assertSessionHasErrors('template_file');

            $this->assertDatabaseCount('monthly_templates', 0);
        } finally {
            @unlink($path);
        }
    }

    public function test_non_admin_cannot_access_monthly_template_management(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->actingAs($viewer)->get(route('admin.templates.monthly.index'))->assertForbidden();
    }

    public function test_upload_is_rejected_when_workbook_source_does_not_match_satker(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $satker = Satker::query()->create(['kode' => 'PUSDIK', 'nama' => 'Pusat Pendidikan']);
        $path = $this->makeWorkbook(sourceCode: 'PUSLUH');

        try {
            $this->actingAs($admin)->post(route('admin.templates.monthly.store'), [
                'satker_id' => $satker->id,
                'template_file' => $this->uploadedFile($path),
            ])->assertSessionHasErrors('template_file');

            $this->assertDatabaseCount('monthly_templates', 0);
        } finally {
            @unlink($path);
        }
    }

    private function makeWorkbook(bool $invalidSeparator = false, ?string $sourceCode = null): string
    {
        $workbook = new Spreadsheet;
        $contents = $workbook->getActiveSheet();
        $contents->setTitle('Daftar Isi');
        $contents->setCellValue('A1', 'Daftar Isi');

        $first = new Worksheet($workbook, 'TEST_01');
        $workbook->addSheet($first);
        $first->setCellValue('A1', 'Jumlah menurut provinsi');
        $first->setCellValue('A2', 'Periode: 2026-10');
        $first->setCellValue('A4', 'Provinsi');
        $first->setCellValue('B4', 'Jumlah');
        $sourceColumn = $invalidSeparator ? 'E' : 'D';
        $first->setCellValue($sourceColumn.'4', 'Provinsi');
        $first->setCellValue($sourceColumn.'5', 'ACEH');
        $first->setCellValue($sourceColumn.'6', 'BALI');

        $second = new Worksheet($workbook, 'TEST_02');
        $workbook->addSheet($second);
        $second->setCellValue('A1', 'Jumlah menurut kabupaten/kota');
        $second->setCellValue('A2', 'Periode: 2026-10');
        $second->setCellValue('A4', 'Kabupaten/Kota');
        $second->setCellValue('B4', 'Jumlah');
        $second->setCellValue('D4', 'Kabupaten/Kota');
        $second->setCellValue('D5', 'KOTA BANDUNG');

        $meta = new Worksheet($workbook, '__META');
        $meta->setSheetState(Worksheet::SHEETSTATE_VERYHIDDEN);
        if ($sourceCode !== null) {
            $meta->setCellValue('A2', 'source_code');
            $meta->setCellValue('B2', $sourceCode);
        }
        $workbook->addSheet($meta);
        $lookup = new Worksheet($workbook, '__LOOKUP');
        $lookup->setSheetState(Worksheet::SHEETSTATE_VERYHIDDEN);
        $workbook->addSheet($lookup);

        $path = tempnam(sys_get_temp_dir(), 'monthly-template-').'.xlsx';
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        return $path;
    }

    private function uploadedFile(string $path): UploadedFile
    {
        return new UploadedFile(
            $path,
            'template.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }
}
