<?php

namespace Tests\Feature;

use App\Jobs\EnrichKusukaNikJob;
use App\Models\KusukaNikCache;
use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Models\Satker;
use App\Models\User;
use App\Services\KusukaApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class KusukaEnrichmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private QuarterlySubmission $submission;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set([
            'services.kusuka.base_url' => 'https://portaldata.kkp.go.id',
            'services.kusuka.username' => 'api-user',
            'services.kusuka.password' => 'api-secret',
            'services.kusuka.connect_timeout' => 1,
            'services.kusuka.timeout' => 2,
        ]);
        app(KusukaApiService::class)->forgetToken();
        RateLimiter::clear(EnrichKusukaNikJob::RATE_LIMIT_KEY);

        $satker = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $pusat = User::factory()->create([
            'satker_id' => $satker->getKey(),
            'role' => 'pusat',
            'is_active' => true,
        ]);
        $template = QuarterlyTemplate::query()->create([
            'satker_id' => $satker->getKey(),
            'nama_data' => 'MASYARAKAT_DILATIH',
            'version' => 1,
            'file_path' => 'templates/test.xlsx',
            'is_active' => true,
            'uploaded_by' => $this->admin->getKey(),
        ]);
        $this->submission = QuarterlySubmission::query()->create([
            'satker_id' => $satker->getKey(),
            'quarterly_template_id' => $template->getKey(),
            'nama_data' => 'MASYARAKAT_DILATIH',
            'tahun' => 2026,
            'triwulan' => 4,
            'import_status' => 'success',
            'enrichment_status' => 'pending',
            'total_rows' => 1,
            'processed_rows' => 1,
            'uploaded_by' => $pusat->getKey(),
        ]);
        DB::table('quarterly_masyarakat_dilatih')->insert([
            'quarterly_submission_id' => $this->submission->getKey(),
            'nama' => 'Budi',
            'nik' => '3201010101010001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_service_caches_login_token_and_supports_nested_api_envelope(): void
    {
        Http::fake([
            '*/api/auth/login' => Http::response([
                'data' => ['token' => 'jwt-token', 'expired' => now()->addHour()->timestamp],
            ]),
            '*/api/kusuka/list_desil_bppsdmkp*' => Http::response([
                'data' => ['data' => [['no_kusuka' => 'KUSUKA-001', 'nama_pelaku_kp' => 'Budi']]],
            ]),
        ]);

        $service = app(KusukaApiService::class);
        $this->assertSame('KUSUKA-001', $service->lookup('3201010101010001')['no_kusuka']);
        $this->assertSame('Budi', $service->lookup('3201010101010001')['nama_pelaku_kp']);

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://portaldata.kkp.go.id/api/auth/login');
        $this->assertSame(1, Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), '/api/auth/login'))->count());
    }

    public function test_service_accepts_actual_login_envelope_with_decoded_jwt_expiry(): void
    {
        Http::fake([
            '*/api/auth/login' => Http::response([
                'status' => 200,
                'data' => [
                    'token' => 'jwt-token',
                    'decoded' => ['exp' => now()->addHour()->timestamp],
                    'user_detail' => [],
                ],
            ]),
            '*/api/kusuka/list_desil_bppsdmkp*' => Http::response(['data' => []]),
        ]);

        $this->assertNull(app(KusukaApiService::class)->lookup('0000000000000000'));
        Http::assertSentCount(2);
    }

    public function test_retry_is_rejected_when_kusuka_check_is_disabled(): void
    {
        Queue::fake();
        config()->set('services.kusuka.check_enabled', false);

        $this->actingAs($this->admin)
            ->post(route('admin.kusuka-enrichment.retry'))
            ->assertRedirect(route('admin.kusuka-enrichment.index'))
            ->assertSessionHas('success', 'Pemeriksaan KUSUKA sedang dimatikan melalui KUSUKA_CHECK_ENABLED=false.');

        Queue::assertNotPushed(EnrichKusukaNikJob::class);
    }

    public function test_disabled_kusuka_check_skips_api_calls_and_completes_submission(): void
    {
        config()->set('services.kusuka.check_enabled', false);
        Http::fake();

        (new EnrichKusukaNikJob($this->submission))->handle(app(KusukaApiService::class));

        Http::assertNothingSent();
        $this->assertSame('completed', $this->submission->fresh()->enrichment_status);
        $this->assertDatabaseCount('kusuka_nik_caches', 0);
    }

    public function test_worker_saves_flat_result_and_never_calls_found_nik_again(): void
    {
        Http::fake([
            '*/api/auth/login' => Http::response([
                'data' => ['token' => 'jwt-token', 'expired' => now()->addHour()->timestamp],
            ]),
            '*/api/kusuka/list_desil_bppsdmkp*' => Http::response(['data' => [[
                'no_kusuka' => 'KUSUKA-001',
                'nama_pelaku_kp' => 'Budi Santoso',
                'jenis_pelaku_kp' => 'usaha',
                'profesi_utama_text' => 'Penangkapan Ikan',
                'prov_text' => 'Jawa Barat',
                'kab_text' => 'Kota Bandung',
                'bentuk_bu_text' => 'Perseorangan',
                'status_text' => 'Aktif',
                'desil_nasional' => '4',
            ]]]),
        ]);

        (new EnrichKusukaNikJob($this->submission))->handle(app(KusukaApiService::class));

        $this->assertDatabaseHas('kusuka_nik_caches', [
            'nik' => '3201010101010001',
            'kusuka_status_pencarian' => 'FOUND',
            'kusuka_no_kusuka' => 'KUSUKA-001',
            'kusuka_nama_pelaku_kp' => 'Budi Santoso',
            'kusuka_desil_nasional' => '4',
        ]);
        $this->assertSame('completed', $this->submission->fresh()->enrichment_status);
        $sentBefore = Http::recorded()->count();

        (new EnrichKusukaNikJob($this->submission))->handle(app(KusukaApiService::class));

        $this->assertCount($sentBefore, Http::recorded());
    }

    public function test_worker_retries_three_times_on_server_error_then_marks_error(): void
    {
        Http::fake(function (Request $request) {
            if (str_ends_with($request->url(), '/api/auth/login')) {
                return Http::response(['data' => [
                    'token' => 'jwt-token', 'expired' => now()->addHour()->timestamp,
                ]]);
            }

            return Http::response(['message' => 'Gangguan'], 500);
        });

        (new EnrichKusukaNikJob($this->submission))->handle(app(KusukaApiService::class));

        $this->assertDatabaseHas('kusuka_nik_caches', [
            'nik' => '3201010101010001',
            'kusuka_status_pencarian' => 'ERROR',
            'retry_count' => 3,
        ]);
        $this->assertSame(4, Http::recorded()->count());
        $this->assertSame('completed', $this->submission->fresh()->enrichment_status);
    }

    public function test_worker_resumes_from_serialized_cursor_for_the_next_nik(): void
    {
        DB::table('quarterly_masyarakat_dilatih')->insert([
            'quarterly_submission_id' => $this->submission->getKey(),
            'nama' => 'Siti',
            'nik' => '3201010101010002',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Http::fake([
            '*/api/auth/login' => Http::response([
                'data' => ['token' => 'jwt-token', 'expired' => now()->addHour()->timestamp],
            ]),
            '*/api/kusuka/list_desil_bppsdmkp*' => Http::response(['data' => []]),
        ]);
        $job = new EnrichKusukaNikJob($this->submission);

        $job->handle(app(KusukaApiService::class));
        $this->assertSame('3201010101010002', $job->currentNik);
        $this->assertSame('processing', $this->submission->fresh()->enrichment_status);

        $job->handle(app(KusukaApiService::class));

        $this->assertNull($job->currentNik);
        $this->assertSame('completed', $this->submission->fresh()->enrichment_status);
        $this->assertDatabaseCount('kusuka_nik_caches', 2);
        $this->assertSame(2, KusukaNikCache::query()->where('kusuka_status_pencarian', 'NOT_FOUND')->count());
    }

    public function test_global_rate_limit_blocks_the_sixty_first_lookup(): void
    {
        Http::fake();
        foreach (range(1, 60) as $attempt) {
            RateLimiter::hit(EnrichKusukaNikJob::RATE_LIMIT_KEY, 60);
        }

        (new EnrichKusukaNikJob($this->submission))->handle(app(KusukaApiService::class));

        Http::assertNothingSent();
        $this->assertSame(60, RateLimiter::attempts(EnrichKusukaNikJob::RATE_LIMIT_KEY));
        $this->assertDatabaseHas('kusuka_nik_caches', [
            'nik' => '3201010101010001',
            'kusuka_status_pencarian' => 'PENDING',
        ]);
        $this->assertSame('processing', $this->submission->fresh()->enrichment_status);
    }

    public function test_admin_can_queue_manual_retry_only_for_not_found_or_error(): void
    {
        Queue::fake();
        KusukaNikCache::query()->create([
            'nik' => '3201010101010001',
            'kusuka_status_pencarian' => 'NOT_FOUND',
            'retry_count' => 0,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.kusuka-enrichment.index'))
            ->assertOk()
            ->assertSee('Jalankan Ulang Enrichment');

        $response = $this->actingAs($this->admin)->post(route('admin.kusuka-enrichment.retry'));

        $response->assertRedirect(route('admin.kusuka-enrichment.index'));
        $this->assertSame('pending', $this->submission->fresh()->enrichment_status);
        Queue::assertPushedOn('kusuka-enrichment', EnrichKusukaNikJob::class);
        Queue::assertPushed(EnrichKusukaNikJob::class, fn (EnrichKusukaNikJob $job): bool => $job->retryOnly);
    }

    public function test_non_admin_cannot_access_enrichment_control(): void
    {
        $pusat = User::factory()->create(['role' => 'pusat', 'is_active' => true]);

        $this->actingAs($pusat)->get(route('admin.kusuka-enrichment.index'))->assertForbidden();
        $this->actingAs($pusat)->post(route('admin.kusuka-enrichment.retry'))->assertForbidden();
    }
}
