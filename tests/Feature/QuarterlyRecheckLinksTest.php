<?php

namespace Tests\Feature;

use App\Jobs\CheckQuarterlyLinksJob;
use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Models\Satker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class QuarterlyRecheckLinksTest extends TestCase
{
    use RefreshDatabase;

    private User $pusat;

    private QuarterlyTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();

        $satker = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->pusat = User::factory()->create([
            'satker_id' => $satker->getKey(),
            'role' => 'pusat',
            'is_active' => true,
        ]);

        $this->template = QuarterlyTemplate::query()->create([
            'satker_id' => $satker->getKey(),
            'nama_data' => 'KELOMPOK_DISULUH',
            'version' => 1,
            'file_path' => 'templates/test.xlsx',
            'is_active' => true,
            'uploaded_by' => $admin->getKey(),
        ]);
    }

    public function test_pusat_can_restart_the_link_check_for_its_own_submission(): void
    {
        $submission = $this->submission([
            'link_check_status' => 'failed',
            'link_check_cursor' => 900,
            'link_check_total' => 900,
            'link_check_failed' => 3,
            'link_check_checked_at' => now(),
        ]);

        DB::table('quarterly_link_failures')->insert([
            'quarterly_submission_id' => $submission->getKey(),
            'source_table' => 'quarterly_kelompok_disuluh',
            'source_id' => 1,
            'column_name' => 'link_profil',
            'url' => 'https://mati.example.test/profil',
            'reason' => 'unreachable',
            'http_status' => 404,
        ]);

        $this->actingAs($this->pusat)
            ->post(route('pusat.quarterly-submissions.recheck-links', $submission))
            ->assertRedirect(route('pusat.quarterly-template.index'))
            ->assertSessionHas('success');

        Queue::assertPushedOn('link-checks', CheckQuarterlyLinksJob::class);

        $submission->refresh();
        $this->assertSame('pending', $submission->link_check_status);
        $this->assertSame(0, $submission->link_check_cursor);
        $this->assertSame(0, $submission->link_check_failed);
        $this->assertNull($submission->link_check_checked_at);
        $this->assertDatabaseCount('quarterly_link_failures', 0);
    }

    public function test_pusat_cannot_restart_a_check_from_another_satker(): void
    {
        $otherSatker = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);
        $submission = $this->submission(['satker_id' => $otherSatker->getKey()]);

        $this->actingAs($this->pusat)
            ->post(route('pusat.quarterly-submissions.recheck-links', $submission))
            ->assertForbidden();

        Queue::assertNotPushed(CheckQuarterlyLinksJob::class);
    }

    public function test_recheck_is_rejected_when_the_import_has_not_succeeded(): void
    {
        $submission = $this->submission(['import_status' => 'failed']);

        $this->actingAs($this->pusat)
            ->post(route('pusat.quarterly-submissions.recheck-links', $submission))
            ->assertRedirect(route('pusat.quarterly-template.index'))
            ->assertSessionHasErrors('link_check');

        Queue::assertNotPushed(CheckQuarterlyLinksJob::class);
    }

    /** @param array<string, mixed> $attributes */
    private function submission(array $attributes = []): QuarterlySubmission
    {
        return QuarterlySubmission::query()->create([
            'satker_id' => $this->pusat->satker_id,
            'quarterly_template_id' => $this->template->getKey(),
            'nama_data' => 'KELOMPOK_DISULUH',
            'tahun' => 2026,
            'triwulan' => 3,
            'file_path' => 'quarterly-uploads/test.xlsx',
            'import_status' => 'success',
            'enrichment_status' => 'pending',
            'uploaded_by' => $this->pusat->getKey(),
            ...$attributes,
        ]);
    }
}
