<?php

namespace Tests\Feature;

use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Models\Satker;
use App\Models\User;
use App\Services\QuarterlyTemplateGenerator;
use App\Services\QuarterlyTemplateImporter;
use App\Services\QuarterlyTemplateParser;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
                ->assertSee('MASYARAKAT_DILATIH')
                ->assertSeeText('Cek status')
                ->assertDontSee('window.location.reload', false);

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

    public function test_previous_quarter_prefills_the_selected_period_only_when_the_active_template_matches(): void
    {
        Storage::fake('local');
        [$template, $sourcePath] = $this->importPesertaDidikTemplate();
        $user = User::factory()->create(['role' => 'pusat', 'satker_id' => $template->satker_id, 'is_active' => true]);
        $period = ['tahun' => 2027, 'triwulan' => 1];
        $availability = route('pusat.quarterly-template.availability', $period);
        $prefilled = route('pusat.quarterly-template.download', [...$period, 'isi' => 'data_sebelumnya']);
        $index = route('pusat.quarterly-template.index');
        $paths = [$sourcePath];

        try {
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-10', config('app.timezone')));
            $this->actingAs($user)->get($index)->assertViewHas('hasPreviousData', false);
            $this->getJson($availability)->assertOk()->assertExactJson(['available' => false]);

            $submission = QuarterlySubmission::query()->create([
                'satker_id' => $template->satker_id,
                'quarterly_template_id' => $template->id,
                'nama_data' => $template->nama_data,
                'tahun' => 2026,
                'triwulan' => 4,
                'import_status' => 'failed',
                'uploaded_by' => $user->id,
            ]);
            $this->get($prefilled)->assertNotFound();

            $submission->update(['import_status' => 'success']);
            DB::table('quarterly_peserta_didik')->insert([
                'quarterly_submission_id' => $submission->id,
                'nama' => 'Nama peserta',
                'nik_kepala_keluarga' => '0123456789012345',
                'provinsi' => 'JAWA BARAT',
            ]);

            $this->get($index)->assertViewHas('hasPreviousData', true);
            $this->getJson($availability)->assertOk()->assertExactJson(['available' => true]);
            $this->getJson(route('pusat.quarterly-template.availability', ['tahun' => 2027, 'triwulan' => 2]))
                ->assertOk()->assertExactJson(['available' => false]);
            $this->getJson(route('pusat.quarterly-template.availability', ['tahun' => 2027, 'triwulan' => 5]))
                ->assertUnprocessable()->assertJsonValidationErrors('triwulan');

            $download = $this->get($prefilled)->assertDownload('PRADATA-MQ-PUSDIK-PESERTA_DIDIK-2027-TW1-DATA-SEBELUMNYA.xlsx');
            $paths[] = $download->baseResponse->getFile()->getPathname();
            $workbook = IOFactory::load(end($paths));
            $sheet = $workbook->getActiveSheet();
            $nikColumn = array_search('nik_kepala_keluarga', QuarterlyTemplateParser::STANDARD_COLUMNS['PESERTA_DIDIK'], true) + 1;
            $this->assertSame('Periode: Triwulan 1 Tahun 2027', $sheet->getCell('A2')->getValue());
            $this->assertNull($sheet->getCell('A6')->getValue());
            $this->assertSame('Nama peserta', $sheet->getCell('A7')->getValue());
            $this->assertNull($sheet->getCell('A10')->getValue());
            $this->assertSame('0123456789012345', $sheet->getCell([$nikColumn, 7])->getValue());
            $this->assertSame('list', $sheet->getDataValidation('P7')->getType());
            $workbook->disconnectWorksheets();

            app(QuarterlyTemplateImporter::class)->import($template->satker, $template->uploader, $sourcePath, 'updated.xlsx');
            $this->get($index)->assertViewHas('hasPreviousData', false);
            $this->getJson($availability)->assertOk()->assertExactJson(['available' => false]);
            $this->get($prefilled)->assertNotFound();
            $download = $this->get(route('pusat.quarterly-template.download', $period))
                ->assertDownload('PRADATA-MQ-PUSDIK-PESERTA_DIDIK-2027-TW1.xlsx');
            $paths[] = $download->baseResponse->getFile()->getPathname();
        } finally {
            CarbonImmutable::setTestNow();
            foreach ($paths as $path) {
                @unlink($path);
            }
        }
    }

    public function test_generator_limits_wilayah_dropdown_to_provinsi_and_kab_kota(): void
    {
        Storage::fake('local');
        [$template, $sourcePath] = $this->importPesertaDidikTemplate();
        $template->references()->delete();
        $template->references()->createMany([
            ['column_name' => 'desa_kel', 'allowed_value' => 'DAGO'],
            ['column_name' => 'desa_kel', 'allowed_value' => 'AIRLANGGA'],
            ['column_name' => 'kecamatan', 'allowed_value' => 'COBLONG'],
            ['column_name' => 'kecamatan', 'allowed_value' => 'GUBENG'],
            ['column_name' => 'provinsi', 'allowed_value' => 'JAWA BARAT'],
            ['column_name' => 'provinsi', 'allowed_value' => 'JAWA TIMUR'],
            ['column_name' => 'kota_kab', 'allowed_value' => 'KOTA BANDUNG'],
            ['column_name' => 'kota_kab', 'allowed_value' => 'KOTA SURABAYA'],
        ]);

        $outputPath = app(QuarterlyTemplateGenerator::class)->generate($template, 2027, 3);

        try {
            $workbook = IOFactory::load($outputPath);
            $sheet = $workbook->getSheetByName('PESERTA_DIDIK');

            $this->assertSame('list', $sheet->getDataValidation('P6')->getType());
            $this->assertSame('$AY$6:$AY$7', $sheet->getDataValidation('P6')->getFormula1());
            $this->assertSame('P6:P100000', $sheet->getDataValidation('P6')->getSqref());
            $this->assertSame('list', $sheet->getDataValidation('P9')->getType());
            $this->assertSame('list', $sheet->getDataValidation('Q6')->getType());
            $this->assertSame('$AZ$6:$AZ$7', $sheet->getDataValidation('Q6')->getFormula1());

            $this->assertFalse($sheet->dataValidationExists('N6'));
            $this->assertFalse($sheet->dataValidationExists('O6'));

            $this->assertSame('JAWA BARAT', $sheet->getCell('AY6')->getValue());
            $this->assertNull($sheet->getCell('AW6')->getValue());
            $this->assertNull($sheet->getCell('AX6')->getValue());
            $this->assertNull($sheet->getCell('AW8')->getValue());

            $workbook->disconnectWorksheets();
        } finally {
            @unlink($outputPath);
            @unlink($sourcePath);
        }
    }

    /** @return array{QuarterlyTemplate, string} */
    private function importPesertaDidikTemplate(): array
    {
        $satker = Satker::query()->create(['kode' => 'PUSDIK', 'nama' => 'Pusat Pendidikan']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $path = $this->makePesertaDidikWorkbook();
        $template = app(QuarterlyTemplateImporter::class)->import($satker, $admin, $path, 'template.xlsx');

        return [$template, $path];
    }

    private function makePesertaDidikWorkbook(): string
    {
        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('PESERTA_DIDIK');
        $sheet->setCellValue('A1', 'Peserta Didik');
        $sheet->setCellValue('A2', 'Periode: Triwulan 1 Tahun 2026');
        $sheet->setCellValue('A10', 'Contoh');

        $columnCount = count(QuarterlyTemplateParser::STANDARD_COLUMNS['PESERTA_DIDIK']);
        for ($column = 1; $column <= $columnCount; $column++) {
            $sheet->setCellValue([$column, 4], 'Kolom '.$column);
            $sheet->setCellValue([$column, 5], $column);
        }

        $sources = [
            14 => ['DAGO', 'AIRLANGGA'],
            15 => ['COBLONG', 'GUBENG'],
            16 => ['JAWA BARAT', 'JAWA TIMUR'],
            17 => ['KOTA BANDUNG', 'KOTA SURABAYA'],
        ];

        foreach ($sources as $ordinal => $values) {
            $sourceColumn = $columnCount + 2 + array_search($ordinal, array_keys($sources), true);
            $sheet->setCellValue([$sourceColumn, 5], $ordinal);
            foreach ($values as $offset => $value) {
                $sheet->setCellValue([$sourceColumn, 6 + $offset], $value);
                $sheet->setCellValue([$sourceColumn, 8 + $offset], $value);
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'quarterly-download-').'.xlsx';
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        return $path;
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
