<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MasterWilayahCsvImporter;
use App\Services\WilayahValidatorService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class MasterWilayahTest extends TestCase
{
    use RefreshDatabase;

    public function test_validator_normalizes_and_validates_hierarchy(): void
    {
        $this->seedWilayah('JAWA BARAT', 'KOTA BANDUNG', 'COBLONG', 'DAGO');

        $result = app(WilayahValidatorService::class)->validate(' jawa barat ', 'kota bandung', ' coblong ', 'dago');

        $this->assertSame([
            'provinsi' => 'JAWA BARAT',
            'kab_kota' => 'KOTA BANDUNG',
            'kecamatan' => 'COBLONG',
            'desa' => 'DAGO',
        ], $result);
    }

    public function test_validator_fails_fast_for_unknown_province_and_mismatched_regency(): void
    {
        $this->seedWilayah('JAWA BARAT', 'KOTA BANDUNG', 'COBLONG', 'DAGO');
        $validator = app(WilayahValidatorService::class);

        try {
            $validator->validate('JAWA TIMUR', 'KOTA BANDUNG', 'COBLONG', 'DAGO');
            $this->fail('Validasi provinsi seharusnya gagal.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString("Provinsi 'JAWA TIMUR'", $exception->getMessage());
        }

        try {
            $validator->validate('JAWA BARAT', 'KOTA SURABAYA', 'COBLONG', 'DAGO');
            $this->fail('Validasi kabupaten/kota seharusnya gagal.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString("Kabupaten/Kota 'KOTA SURABAYA'", $exception->getMessage());
        }
    }

    public function test_admin_can_replace_master_wilayah_from_csv(): void
    {
        Storage::fake('local');
        $this->seedWilayah('DATA', 'LAMA', 'AKAN', 'HILANG');
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $csv = "kode_desa,nama_desa,kode_kecamatan,nama_kecamatan,kode_kab_kota,nama_kab_kota,kode_provinsi,nama_provinsi\n".
            "32.73.05.1001,Dago,32.73.05,Coblong,32.73,Kota Bandung,32,Jawa Barat\n".
            "35.78.01.1001,Airlangga,35.78.01,Gubeng,35.78,Kota Surabaya,35,Jawa Timur\n";

        $response = $this->actingAs($admin)->post(route('admin.wilayah.update'), [
            'desa_csv' => UploadedFile::fake()->createWithContent('desa.csv', $csv),
        ]);

        $response->assertRedirect(route('admin.wilayah.index'))->assertSessionHas('success');
        $this->assertDatabaseCount('master_wilayahs', 2);
        $this->assertDatabaseHas('master_wilayahs', ['provinsi' => 'JAWA BARAT', 'kab_kota' => 'KOTA BANDUNG', 'desa' => 'DAGO']);
        $this->assertDatabaseMissing('master_wilayahs', ['provinsi' => 'DATA']);
        Storage::disk('local')->assertExists('master-wilayah/desa-latest.csv');
    }

    public function test_invalid_csv_rolls_back_existing_master_data(): void
    {
        $this->seedWilayah('JAWA BARAT', 'KOTA BANDUNG', 'COBLONG', 'DAGO');
        $path = tempnam(sys_get_temp_dir(), 'wilayah-invalid-');
        file_put_contents($path, "nama_desa,nama_kecamatan,nama_kab_kota,nama_provinsi\nDAGO,,KOTA BANDUNG,JAWA BARAT\n");

        $this->expectException(RuntimeException::class);

        try {
            app(MasterWilayahCsvImporter::class)->import($path);
        } finally {
            $this->assertDatabaseHas('master_wilayahs', ['provinsi' => 'JAWA BARAT', 'desa' => 'DAGO']);
            @unlink($path);
        }
    }

    private function seedWilayah(string $provinsi, string $kabKota, string $kecamatan, string $desa): void
    {
        DB::table('master_wilayahs')->insert([
            'provinsi' => $provinsi,
            'kab_kota' => $kabKota,
            'kecamatan' => $kecamatan,
            'desa' => $desa,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
