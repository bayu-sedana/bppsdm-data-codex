<?php

namespace Tests\Feature;

use App\Models\QuarterlyTemplate;
use App\Models\Satker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class QuarterlyTemplateManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_and_version_standard_quarterly_template(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $satker = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);
        $path = $this->makeStandardWorkbook();

        try {
            foreach ([1, 2] as $version) {
                $this->actingAs($admin)->post(route('admin.templates.quarterly.store'), [
                    'satker_id' => $satker->id,
                    'template_file' => $this->uploadedFile($path),
                ])->assertRedirect(route('admin.templates.quarterly.index'));

                Storage::disk('local')->assertExists("quarterly-templates/PUSLAT/MASYARAKAT_DILATIH/v{$version}.xlsx");
            }

            $first = QuarterlyTemplate::query()->where('version', 1)->firstOrFail();
            $second = QuarterlyTemplate::query()->where('version', 2)->with('references')->firstOrFail();
            $this->assertFalse($first->is_active);
            $this->assertTrue($second->is_active);
            $this->assertSame('MASYARAKAT_DILATIH', $second->nama_data);
            $this->assertSame(
                ['Laki-Laki', 'Perempuan'],
                $second->references->where('column_name', 'jenis_kelamin')->pluck('allowed_value')->all(),
            );
        } finally {
            @unlink($path);
        }
    }

    public function test_known_dataset_must_match_selected_satker(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $satker = Satker::query()->create(['kode' => 'PUSDIK', 'nama' => 'Pusat Pendidikan']);
        $path = $this->makeStandardWorkbook();

        try {
            $this->actingAs($admin)->post(route('admin.templates.quarterly.store'), [
                'satker_id' => $satker->id,
                'template_file' => $this->uploadedFile($path),
            ])->assertSessionHasErrors('template_file');

            $this->assertDatabaseCount('quarterly_templates', 0);
        } finally {
            @unlink($path);
        }
    }

    public function test_pusss_accepts_a_future_dataset_structure(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $satker = Satker::query()->create(['kode' => 'PUSSS', 'nama' => 'Pusat Standardisasi']);
        $path = $this->makeGenericWorkbook();

        try {
            $this->actingAs($admin)->post(route('admin.templates.quarterly.store'), [
                'satker_id' => $satker->id,
                'template_file' => $this->uploadedFile($path),
            ])->assertRedirect(route('admin.templates.quarterly.index'));

            $this->assertDatabaseHas('quarterly_templates', [
                'satker_id' => $satker->id,
                'nama_data' => 'SERTIFIKASI_KOMPETENSI',
                'is_active' => true,
            ]);
            $this->assertDatabaseHas('quarterly_template_references', [
                'column_name' => 'status',
                'allowed_value' => 'Aktif',
            ]);
        } finally {
            @unlink($path);
        }
    }

    private function makeStandardWorkbook(): string
    {
        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('MASYARAKAT_DILATIH');
        $sheet->setCellValue('A1', 'Masyarakat yang dilatih');
        $sheet->setCellValue('A2', 'Periode: Triwulan 3 Tahun 2026');

        for ($column = 1; $column <= 21; $column++) {
            $sheet->setCellValue([$column, 4], 'Kolom '.$column);
            $sheet->setCellValue([$column, 5], $column);
        }

        $sheet->setCellValue('W4', 'Jenis Kelamin');
        $sheet->setCellValue('W5', 7);
        $sheet->setCellValue('W6', 'Laki-Laki');
        $sheet->setCellValue('W7', 'Perempuan');

        $hidden = new Worksheet($workbook, 'Internal');
        $hidden->setSheetState(Worksheet::SHEETSTATE_HIDDEN);
        $workbook->addSheet($hidden);

        return $this->saveWorkbook($workbook);
    }

    private function makeGenericWorkbook(): string
    {
        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('SERTIFIKASI_KOMPETENSI');
        $sheet->setCellValue('A1', 'Sertifikasi kompetensi');
        $sheet->setCellValue('A2', 'Periode: Triwulan 3 Tahun 2026');
        $sheet->setCellValue('A4', 'Nama');
        $sheet->setCellValue('B4', 'Status');
        $sheet->setCellValue('A5', 1);
        $sheet->setCellValue('B5', 2);
        $sheet->setCellValue('D4', 'Status');
        $sheet->setCellValue('D5', 2);
        $sheet->setCellValue('D6', 'Aktif');

        return $this->saveWorkbook($workbook);
    }

    private function saveWorkbook(Spreadsheet $workbook): string
    {
        $path = tempnam(sys_get_temp_dir(), 'quarterly-template-').'.xlsx';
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
