<?php

namespace Tests\Feature;

use App\Models\QuarterlyTemplate;
use App\Models\Satker;
use App\Models\User;
use App\Support\UploadLimit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class UploadSizeLimitTest extends TestCase
{
    use RefreshDatabase;

    private User $pusat;

    protected function setUp(): void
    {
        parent::setUp();

        $satker = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);

        $this->pusat = User::factory()->create([
            'satker_id' => $satker->getKey(),
            'role' => 'pusat',
            'is_active' => true,
        ]);
    }

    public function test_oversized_post_redirects_back_to_the_form_with_a_marker(): void
    {
        $this->actingAs($this->pusat);

        $response = $this->call('POST', route('pusat.quarterly-submissions.store'), [], [], [], [
            'CONTENT_LENGTH' => $this->postMaxBytes() + 1,
            'HTTP_REFERER' => route('pusat.quarterly-template.index'),
        ]);

        $response->assertRedirect(route('pusat.quarterly-template.index').'?upload_error=post_too_large');
    }

    public function test_oversized_post_returns_json_413_for_api_style_requests(): void
    {
        $response = $this->call('POST', route('pusat.quarterly-submissions.store'), [], [], [], [
            'CONTENT_LENGTH' => $this->postMaxBytes() + 1,
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $response->assertStatus(413)->assertJson([
            'message' => 'Berkas melebihi batas unggah 50 MB. Kompres atau pecah berkasnya, lalu kirim ulang.',
        ]);
    }

    public function test_foreign_referer_is_not_used_as_redirect_target(): void
    {
        $this->actingAs($this->pusat);

        $response = $this->call('POST', route('pusat.quarterly-submissions.store'), [], [], [], [
            'CONTENT_LENGTH' => $this->postMaxBytes() + 1,
            'HTTP_REFERER' => 'https://contoh.example.test/pusat/quarterly-template',
        ]);

        $response->assertRedirect(route('dashboard').'?upload_error=post_too_large');
    }

    public function test_upload_form_shows_the_limit_marker_and_matches_the_config(): void
    {
        QuarterlyTemplate::query()->create([
            'satker_id' => $this->pusat->satker_id,
            'nama_data' => 'MASYARAKAT_DILATIH',
            'version' => 1,
            'file_path' => 'templates/test.xlsx',
            'is_active' => true,
            'uploaded_by' => $this->pusat->getKey(),
        ]);

        $this->actingAs($this->pusat)
            ->get(route('pusat.quarterly-template.index', ['upload_error' => 'post_too_large']))
            ->assertOk()
            ->assertSee('Ukuran berkas melebihi batas unggah 50 MB.')
            ->assertSee('data-max-kb="51200"', false)
            ->assertSee('maksimal 50 MB.');
    }

    public function test_validation_message_follows_the_configured_limit(): void
    {
        config(['upload.quarterly_submission' => 1]);

        $response = $this->actingAs($this->pusat)->post(route('pusat.quarterly-submissions.store'), [
            'tahun' => 2026,
            'triwulan' => 4,
            'file' => UploadedFile::fake()->create('data.xlsx', 2048),
        ]);

        $response->assertSessionHasErrors(['file' => 'Ukuran file maksimal 1 MB.']);
    }

    public function test_upload_limit_reads_its_values_from_the_config_file(): void
    {
        $this->assertSame(50, UploadLimit::megabytes('quarterly_submission'));
        $this->assertSame(51200, UploadLimit::kilobytes('quarterly_submission'));
        $this->assertSame(30, UploadLimit::megabytes('monthly_template'));
        $this->assertSame(20480, UploadLimit::kilobytes('master_wilayah_csv'));
        $this->assertSame('monthly_template', UploadLimit::keyForPath('admin/templates/monthly'));
        $this->assertSame('quarterly_template', UploadLimit::keyForPath('admin/templates/quarterly'));
        $this->assertSame('master_wilayah_csv', UploadLimit::keyForPath('admin/wilayah'));
    }

    /**
     * Batas post_max_size aktif, dibaca dengan cara yang sama seperti
     * ValidatePostSize, supaya test tidak bergantung pada nilai tertentu.
     */
    private function postMaxBytes(): int
    {
        $value = trim((string) ini_get('post_max_size'));
        $number = (int) $value;

        $bytes = match (strtoupper(substr($value, -1))) {
            'K' => $number * 1024,
            'M' => $number * 1048576,
            'G' => $number * 1073741824,
            default => $number,
        };

        if ($bytes <= 0) {
            $this->markTestSkipped('Test ini memerlukan post_max_size yang terbatas.');
        }

        return $bytes;
    }
}
