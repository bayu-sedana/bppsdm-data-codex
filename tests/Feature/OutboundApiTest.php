<?php

namespace Tests\Feature;

use App\Models\ApiClient;
use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Models\Satker;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OutboundApiTest extends TestCase
{
    use RefreshDatabase;

    private ApiClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'outbound_api.jwt_secret' => str_repeat('t', 32),
            'outbound_api.jwt_ttl' => 3600,
            'outbound_api.jwt_issuer' => 'https://pradata.test',
        ]);

        $this->client = ApiClient::query()->create([
            'client_name' => 'Sistem Pelaporan Nasional',
            'username' => 'integrasi-nasional',
            'password' => 'password-rahasia',
            'is_active' => true,
        ]);
    }

    public function test_active_client_can_login_and_receive_bearer_token(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'username' => 'integrasi-nasional',
            'password' => 'password-rahasia',
        ]);

        $response->assertOk()
            ->assertExactJsonStructure([
                'status',
                'message',
                'data' => ['token', 'expired'],
            ])
            ->assertJsonPath('status', 200)
            ->assertJsonPath('message', 'Berhasil');

        $this->assertCount(3, explode('.', $response->json('data.token')));
        $this->assertGreaterThan(time(), $response->json('data.expired'));
        $this->assertNotNull($this->client->fresh()->last_login_at);
    }

    public function test_invalid_or_inactive_credentials_are_rejected_without_issuing_token(): void
    {
        $this->postJson('/api/auth/login', [
            'username' => $this->client->username,
            'password' => 'salah',
        ])->assertUnauthorized()->assertJsonPath('data', null);

        $this->client->update(['is_active' => false]);

        $this->postJson('/api/auth/login', [
            'username' => $this->client->username,
            'password' => 'password-rahasia',
        ])->assertUnauthorized()->assertJsonPath('data', null);
    }

    public function test_available_endpoint_requires_valid_token_and_active_client(): void
    {
        $this->getJson('/api/v1/triwulan/available?tahun=2026')->assertUnauthorized();
        $this->withToken('token-rusak')
            ->getJson('/api/v1/triwulan/available?tahun=2026')
            ->assertUnauthorized();

        $expiredToken = JWT::encode([
            'iss' => 'https://pradata.test',
            'aud' => 'pradata-mq-outbound-api',
            'sub' => (string) $this->client->id,
            'iat' => time() - 120,
            'nbf' => time() - 120,
            'exp' => time() - 60,
        ], str_repeat('t', 32), 'HS256');
        $this->withToken($expiredToken)
            ->getJson('/api/v1/triwulan/available?tahun=2026')
            ->assertUnauthorized();

        $token = $this->loginToken();
        $this->client->update(['is_active' => false]);

        $this->withToken($token)
            ->getJson('/api/v1/triwulan/available?tahun=2026')
            ->assertUnauthorized();
    }

    public function test_available_endpoint_lists_successful_submissions_and_found_rows_for_year(): void
    {
        [$satker, $uploader] = $this->makeSatkerAndUploader();
        $training = $this->makeSubmission($satker, $uploader, 'MASYARAKAT_DILATIH', 2026, 2, 'success', 3);
        $extension = $this->makeSubmission($satker, $uploader, 'KELOMPOK_DISULUH', 2026, 3, 'success', 1);
        $this->makeSubmission($satker, $uploader, 'PESERTA_DIDIK', 2025, 4, 'success', 10);
        $this->makeSubmission($satker, $uploader, 'PESERTA_DIDIK', 2026, 4, 'failed', 10);

        DB::table('quarterly_masyarakat_dilatih')->insert([
            ['quarterly_submission_id' => $training->id, 'nik' => '3201010101010001', 'nama' => 'Satu'],
            ['quarterly_submission_id' => $training->id, 'nik' => '3201010101010002', 'nama' => 'Dua'],
            ['quarterly_submission_id' => $training->id, 'nik' => '3201010101010003', 'nama' => 'Tiga'],
        ]);
        DB::table('quarterly_kelompok_disuluh')->insert([
            'quarterly_submission_id' => $extension->id,
            'nik_ketua_kelompok' => '3201010101010004',
            'nama_kelompok' => 'Mina Jaya',
        ]);
        DB::table('kusuka_nik_caches')->insert([
            ['nik' => '3201010101010001', 'kusuka_status_pencarian' => 'FOUND'],
            ['nik' => '3201010101010002', 'kusuka_status_pencarian' => 'NOT_FOUND'],
            ['nik' => '3201010101010004', 'kusuka_status_pencarian' => 'FOUND'],
        ]);

        $response = $this->withToken($this->loginToken())
            ->getJson('/api/v1/triwulan/available?tahun=2026');

        $response->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonPath('message', 'Berhasil')
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'nama_data' => 'MASYARAKAT_DILATIH',
                'satker' => 'PUSLAT',
                'tahun' => 2026,
                'triwulan' => 2,
                'total_rows' => 3,
                'enriched_rows' => 1,
            ])
            ->assertJsonFragment([
                'nama_data' => 'KELOMPOK_DISULUH',
                'satker' => 'PUSLAT',
                'tahun' => 2026,
                'triwulan' => 3,
                'total_rows' => 1,
                'enriched_rows' => 1,
            ]);

        $this->assertNotNull($response->json('data.0.last_updated_at'));
    }

    public function test_available_endpoint_validates_year(): void
    {
        $this->withToken($this->loginToken())
            ->getJson('/api/v1/triwulan/available')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tahun');
    }

    private function loginToken(): string
    {
        return $this->postJson('/api/auth/login', [
            'username' => $this->client->username,
            'password' => 'password-rahasia',
        ])->assertOk()->json('data.token');
    }

    /** @return array{Satker, User} */
    private function makeSatkerAndUploader(): array
    {
        $satker = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);
        $uploader = User::factory()->create([
            'role' => 'pusat',
            'satker_id' => $satker->id,
            'is_active' => true,
        ]);

        return [$satker, $uploader];
    }

    private function makeSubmission(
        Satker $satker,
        User $uploader,
        string $dataset,
        int $year,
        int $quarter,
        string $status,
        int $totalRows,
    ): QuarterlySubmission {
        $template = QuarterlyTemplate::query()->create([
            'satker_id' => $satker->id,
            'nama_data' => $dataset,
            'version' => $year * 10 + $quarter,
            'file_path' => "templates/{$dataset}-{$year}-{$quarter}.xlsx",
            'is_active' => true,
            'uploaded_by' => $uploader->id,
        ]);

        return QuarterlySubmission::query()->create([
            'satker_id' => $satker->id,
            'quarterly_template_id' => $template->id,
            'nama_data' => $dataset,
            'tahun' => $year,
            'triwulan' => $quarter,
            'import_status' => $status,
            'enrichment_status' => 'completed',
            'total_rows' => $totalRows,
            'processed_rows' => $totalRows,
            'uploaded_by' => $uploader->id,
        ]);
    }
}
