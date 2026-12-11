<?php

namespace Tests\Feature;

use App\Jobs\CheckQuarterlyLinksJob;
use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Models\Satker;
use App\Models\User;
use App\Services\QuarterlyLinkValidatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckQuarterlyLinksJobTest extends TestCase
{
    use RefreshDatabase;

    private Satker $satker;

    private User $admin;

    private QuarterlyTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();

        $this->satker = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->template = QuarterlyTemplate::query()->create([
            'satker_id' => $this->satker->getKey(),
            'nama_data' => 'KELOMPOK_DISULUH',
            'version' => 1,
            'file_path' => 'templates/test.xlsx',
            'is_active' => true,
            'uploaded_by' => $this->admin->getKey(),
        ]);
    }

    public function test_reachable_links_complete_the_check_without_failures(): void
    {
        Http::fake(['https://ok.example.test/*' => Http::response('', 200)]);

        $submission = $this->submission();
        $this->kelompokRow($submission, 'Kelompok Mina', 'https://ok.example.test/profil');

        $this->runJob($submission);

        $submission->refresh();
        $this->assertSame('completed', $submission->link_check_status);
        $this->assertSame(0, $submission->link_check_failed);
        $this->assertSame(1, $submission->link_check_total);
        $this->assertNotNull($submission->link_check_checked_at);
        $this->assertDatabaseCount('quarterly_link_failures', 0);
    }

    public function test_unreachable_links_are_recorded_and_mark_the_check_failed(): void
    {
        Http::fake([
            'https://ok.example.test/*' => Http::response('', 200),
            'https://mati.example.test/*' => Http::response('', 404),
        ]);

        $submission = $this->submission();
        $this->kelompokRow($submission, 'Kelompok Mina', 'https://ok.example.test/profil', 'https://mati.example.test/pengesahan');

        $this->runJob($submission);

        $submission->refresh();
        $this->assertSame('failed', $submission->link_check_status);
        $this->assertSame(1, $submission->link_check_failed);
        $this->assertDatabaseHas('quarterly_link_failures', [
            'quarterly_submission_id' => $submission->getKey(),
            'column_name' => 'link_pengesahan',
            'reason' => 'unreachable',
            'http_status' => 404,
            'record_label' => 'Kelompok Mina',
        ]);
    }

    public function test_malformed_links_are_recorded_without_an_http_call(): void
    {
        Http::fake(['*' => Http::response('', 200)]);

        $submission = $this->submission();
        $this->kelompokRow($submission, 'Kelompok Mina', 'bukan-url', 'juga-bukan-url', 'masih-bukan-url');

        $this->runJob($submission);

        Http::assertNothingSent();
        $this->assertDatabaseHas('quarterly_link_failures', [
            'quarterly_submission_id' => $submission->getKey(),
            'column_name' => 'link_profil',
            'reason' => 'format',
            'http_status' => null,
        ]);
        $this->assertDatabaseCount('quarterly_link_failures', 3);
        $this->assertSame('failed', $submission->fresh()->link_check_status);
    }

    public function test_head_rejection_falls_back_to_get(): void
    {
        Http::fake(function ($request) {
            return $request->method() === 'HEAD'
                ? Http::response('', 405)
                : Http::response('', 200);
        });

        $submission = $this->submission();
        $this->kelompokRow($submission, 'Kelompok Mina', 'https://ok.example.test/profil');

        $this->runJob($submission);

        $this->assertSame('completed', $submission->fresh()->link_check_status);
    }

    public function test_check_resumes_from_the_saved_cursor(): void
    {
        Http::fake(['https://mati.example.test/*' => Http::response('', 404)]);

        $submission = $this->submission();
        $first = $this->kelompokRow($submission, 'Kelompok Pertama', 'https://mati.example.test/satu');
        $this->kelompokRow($submission, 'Kelompok Kedua', 'https://mati.example.test/dua');

        $submission->update(['link_check_cursor' => $first]);

        $this->runJob($submission);

        $this->assertSame(1, $submission->fresh()->link_check_total);
        $this->assertDatabaseMissing('quarterly_link_failures', ['record_label' => 'Kelompok Pertama']);
        $this->assertDatabaseHas('quarterly_link_failures', ['record_label' => 'Kelompok Kedua']);
    }

    public function test_running_the_job_twice_does_not_duplicate_failures(): void
    {
        Http::fake([
            'https://mati.example.test/*' => Http::response('', 404),
            '*' => Http::response('', 200),
        ]);

        $submission = $this->submission();
        $this->kelompokRow($submission, 'Kelompok Mina', 'https://mati.example.test/profil');

        $this->runJob($submission);
        $submission->update(['link_check_cursor' => 0]);
        $this->runJob($submission);

        $this->assertDatabaseCount('quarterly_link_failures', 1);
        $this->assertSame(1, $submission->fresh()->link_check_failed);
    }

    public function test_dataset_without_link_columns_is_completed_immediately(): void
    {
        Http::fake();

        $template = QuarterlyTemplate::query()->create([
            'satker_id' => $this->satker->getKey(),
            'nama_data' => 'MASYARAKAT_DILATIH',
            'version' => 1,
            'file_path' => 'templates/masyarakat.xlsx',
            'is_active' => true,
            'uploaded_by' => $this->admin->getKey(),
        ]);

        $submission = QuarterlySubmission::query()->create([
            'satker_id' => $this->satker->getKey(),
            'quarterly_template_id' => $template->getKey(),
            'nama_data' => 'MASYARAKAT_DILATIH',
            'tahun' => 2026,
            'triwulan' => 3,
            'file_path' => 'quarterly-uploads/test.xlsx',
            'import_status' => 'success',
            'enrichment_status' => 'pending',
            'uploaded_by' => $this->admin->getKey(),
        ]);

        $this->runJob($submission);

        Http::assertNothingSent();
        $this->assertSame('completed', $submission->fresh()->link_check_status);
    }

    public function test_disabled_link_check_completes_without_requests(): void
    {
        Http::fake();
        config(['services.link_check.enabled' => false]);

        $submission = $this->submission();
        $this->kelompokRow($submission, 'Kelompok Mina', 'https://mati.example.test/profil');

        $this->runJob($submission);

        Http::assertNothingSent();
        $this->assertSame('completed', $submission->fresh()->link_check_status);
    }

    public function test_import_that_has_not_succeeded_is_skipped(): void
    {
        Http::fake();

        $submission = $this->submission(['import_status' => 'failed']);

        $this->runJob($submission);

        Http::assertNothingSent();
        $this->assertSame('pending', $submission->fresh()->link_check_status);
    }

    private function runJob(QuarterlySubmission $submission): void
    {
        (new CheckQuarterlyLinksJob($submission))->handle(app(QuarterlyLinkValidatorService::class));
    }

    /** @param array<string, mixed> $attributes */
    private function submission(array $attributes = []): QuarterlySubmission
    {
        return QuarterlySubmission::query()->create([
            'satker_id' => $this->satker->getKey(),
            'quarterly_template_id' => $this->template->getKey(),
            'nama_data' => 'KELOMPOK_DISULUH',
            'tahun' => 2026,
            'triwulan' => 3,
            'file_path' => 'quarterly-uploads/test.xlsx',
            'import_status' => 'success',
            'enrichment_status' => 'pending',
            'uploaded_by' => $this->admin->getKey(),
            ...$attributes,
        ]);
    }

    private function kelompokRow(
        QuarterlySubmission $submission,
        string $label,
        string $profil,
        ?string $pengesahan = null,
        ?string $piagam = null,
    ): int {
        return DB::table('quarterly_kelompok_disuluh')->insertGetId([
            'quarterly_submission_id' => $submission->getKey(),
            'nama_kelompok' => $label,
            'nik_ketua_kelompok' => '3201010101010004',
            'link_profil' => $profil,
            'link_pengesahan' => $pengesahan ?? 'https://ok.example.test/pengesahan',
            'link_piagam' => $piagam ?? 'https://ok.example.test/piagam',
        ]);
    }
}
