<?php

namespace Tests\Feature;

use App\Models\QuarterlyTemplate;
use App\Models\Satker;
use App\Models\User;
use App\Services\QuarterlyTemplateGenerator;
use App\Services\QuarterlyTemplateImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class QuarterlyTemplateDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_generator_sets_selected_period_latest_sources_and_dropdown(): void
    {
        Storage::fake('local');
        [$template, $sourcePath] = $this->importTemplate();
        $template->references()->delete();
        $template->references()->createMany([
            ['column_name' => 'jenis_kelamin', 'allowed_value' => 'Pria'],
            ['column_name' => 'jenis_kelamin', 'allowed_value' => 'Wanita'],
        ]);

        $outputPath = app(QuarterlyTemplateGenerator::class)->generate($template, 2027, 2);

        try {
            $workbook = IOFactory::load($outputPath);
            $sheet = $workbook->getSheetByName('MASYARAKAT_DILATIH');
            $this->assertSame('Periode: Triwulan 2 Tahun 2027', $sheet->getCell('A2')->getValue());
            $this->assertSame('Pria', $sheet->getCell('W6')->getValue());
            $this->assertSame('Wanita', $sheet->getCell('W7')->getValue());
            $this->assertSame('$W$6:$W$7', $sheet->getDataValidation('G6')->getFormula1());
            $this->assertSame('list', $sheet->getDataValidation('G6')->getType());
            $workbook->disconnectWorksheets();
        } finally {
            @unlink($outputPath);
            @unlink($sourcePath);
        }
    }

    public function test_pusat_can_choose_period_and_download_only_its_active_template(): void
    {
        Storage::fake('local');
        [$template, $sourcePath] = $this->importTemplate();
        $pusat = User::factory()->create([
            'role' => 'pusat',
            'satker_id' => $template->satker_id,
            'is_active' => true,
        ]);
        $otherSatker = Satker::query()->create(['kode' => 'PUSDIK', 'nama' => 'Pusat Pendidikan']);
        $otherPusat = User::factory()->create([
            'role' => 'pusat',
            'satker_id' => $otherSatker->getKey(),
            'is_active' => true,
        ]);

        try {
            $this->actingAs($pusat)->get(route('pusat.quarterly-template.index'))
                ->assertOk()
                ->assertSee('MASYARAKAT_DILATIH');

            $this->actingAs($pusat)->get(route('pusat.quarterly-template.download', [
                'tahun' => 2028,
                'triwulan' => 4,
            ]))->assertOk()->assertDownload('PRADATA-MQ-PUSLAT-MASYARAKAT_DILATIH-2028-TW4.xlsx');

            $this->actingAs($otherPusat)->get(route('pusat.quarterly-template.download', [
                'tahun' => 2028,
                'triwulan' => 4,
            ]))->assertNotFound();
        } finally {
            @unlink($sourcePath);
        }
    }

    public function test_invalid_period_is_rejected(): void
    {
        Storage::fake('local');
        [$template, $sourcePath] = $this->importTemplate();
        $pusat = User::factory()->create([
            'role' => 'pusat',
            'satker_id' => $template->satker_id,
            'is_active' => true,
        ]);

        try {
            $this->actingAs($pusat)->get(route('pusat.quarterly-template.download', [
                'tahun' => 1999,
                'triwulan' => 5,
            ]))->assertSessionHasErrors(['tahun', 'triwulan']);
        } finally {
            @unlink($sourcePath);
        }
    }

    /** @return array{QuarterlyTemplate, string} */
    private function importTemplate(): array
    {
        $satker = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $path = $this->makeWorkbook();
        $template = app(QuarterlyTemplateImporter::class)->import($satker, $admin, $path, 'template.xlsx');

        return [$template, $path];
    }

    private function makeWorkbook(): string
    {
        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('MASYARAKAT_DILATIH');
        $sheet->setCellValue('A1', 'Masyarakat yang dilatih');
        $sheet->setCellValue('A2', 'Periode: Triwulan 1 Tahun 2026');

        for ($column = 1; $column <= 21; $column++) {
            $sheet->setCellValue([$column, 4], 'Kolom '.$column);
            $sheet->setCellValue([$column, 5], $column);
        }

        $sheet->setCellValue('W4', 'Jenis Kelamin');
        $sheet->setCellValue('W5', 7);
        $sheet->setCellValue('W6', 'Laki-Laki');
        $sheet->setCellValue('W7', 'Perempuan');

        $path = tempnam(sys_get_temp_dir(), 'quarterly-download-').'.xlsx';
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        return $path;
    }
}
