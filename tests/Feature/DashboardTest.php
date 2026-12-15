<?php

namespace Tests\Feature;

use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplate;
use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Models\Satker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_pusat_dashboard_shows_two_history_sections_and_empty_states(): void
    {
        $satker = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);
        $pusat = User::factory()->create([
            'satker_id' => $satker->id,
            'role' => 'pusat',
            'is_active' => true,
        ]);

        $this->actingAs($pusat)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Data Bulanan')
            ->assertSeeText('Belum ada data bulanan yang pernah diunggah.')
            ->assertSeeText('Data Triwulan')
            ->assertSeeText('Belum ada data triwulan yang pernah diunggah.')
            ->assertSeeText('Manajemen Data Bulanan')
            ->assertSeeText('Manajemen Data Triwulan')
            ->assertSee(route('monthly-data.index'))
            ->assertSee(route('quarterly-data.index'))
            ->assertDontSeeText('Satker terjangkau')
            ->assertDontSeeText('Alur kerja utama')
            ->assertDontSeeText('Status sistem');
    }

    public function test_pusat_dashboard_scopes_orders_and_limits_submission_history(): void
    {
        $ownSatker = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);
        $otherSatker = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);
        $pusat = User::factory()->create([
            'satker_id' => $ownSatker->id,
            'role' => 'pusat',
            'is_active' => true,
        ]);
        $otherUploader = User::factory()->create([
            'satker_id' => $otherSatker->id,
            'role' => 'pusat',
            'is_active' => true,
        ]);

        $monthlyTemplate = MonthlyTemplate::query()->create([
            'satker_id' => $ownSatker->id,
            'version' => 1,
            'file_path' => 'templates/monthly-own.xlsx',
            'is_active' => true,
            'uploaded_by' => $pusat->id,
        ]);
        $otherMonthlyTemplate = MonthlyTemplate::query()->create([
            'satker_id' => $otherSatker->id,
            'version' => 1,
            'file_path' => 'templates/monthly-other.xlsx',
            'is_active' => true,
            'uploaded_by' => $otherUploader->id,
        ]);
        $quarterlyTemplate = QuarterlyTemplate::query()->create([
            'satker_id' => $ownSatker->id,
            'nama_data' => 'KELOMPOK_DISULUH',
            'version' => 1,
            'file_path' => 'templates/quarterly-own.xlsx',
            'is_active' => true,
            'uploaded_by' => $pusat->id,
        ]);
        $otherQuarterlyTemplate = QuarterlyTemplate::query()->create([
            'satker_id' => $otherSatker->id,
            'nama_data' => 'KELOMPOK_DISULUH',
            'version' => 1,
            'file_path' => 'templates/quarterly-other.xlsx',
            'is_active' => true,
            'uploaded_by' => $otherUploader->id,
        ]);

        $statuses = ['pending', 'processing', 'success', 'failed'];

        foreach (range(1, 11) as $index) {
            MonthlySubmission::query()->forceCreate([
                'satker_id' => $ownSatker->id,
                'monthly_template_id' => $monthlyTemplate->id,
                'tahun' => 2020 + $index,
                'bulan' => $index,
                'file_path' => "monthly/{$index}.xlsx",
                'status' => $statuses[($index - 1) % count($statuses)],
                'error_message' => $index === 8 ? 'Kesalahan dashboard bulanan' : null,
                'total_rows' => 100,
                'processed_rows' => $index === 10 ? 25 : 100,
                'uploaded_by' => $pusat->id,
                'created_at' => now()->subMinutes(11 - $index),
                'updated_at' => now()->subMinutes(11 - $index),
            ]);

            QuarterlySubmission::query()->forceCreate([
                'satker_id' => $ownSatker->id,
                'quarterly_template_id' => $quarterlyTemplate->id,
                'nama_data' => 'KELOMPOK_DISULUH',
                'tahun' => 2020 + $index,
                'triwulan' => (($index - 1) % 4) + 1,
                'file_path' => "quarterly/{$index}.xlsx",
                'import_status' => $statuses[($index - 1) % count($statuses)],
                'enrichment_status' => $index === 11 ? 'completed' : 'pending',
                'total_rows' => 100,
                'processed_rows' => $index === 10 ? 25 : 100,
                'error_message' => $index === 8 ? 'Kesalahan dashboard triwulan' : null,
                'uploaded_by' => $pusat->id,
                'created_at' => now()->subMinutes(11 - $index),
                'updated_at' => now()->subMinutes(11 - $index),
            ]);
        }

        MonthlySubmission::query()->create([
            'satker_id' => $otherSatker->id,
            'monthly_template_id' => $otherMonthlyTemplate->id,
            'tahun' => 2099,
            'bulan' => 12,
            'status' => 'success',
            'total_rows' => 999,
            'processed_rows' => 999,
            'uploaded_by' => $otherUploader->id,
        ]);
        QuarterlySubmission::query()->create([
            'satker_id' => $otherSatker->id,
            'quarterly_template_id' => $otherQuarterlyTemplate->id,
            'nama_data' => 'KELOMPOK_DISULUH',
            'tahun' => 2099,
            'triwulan' => 4,
            'import_status' => 'success',
            'enrichment_status' => 'completed',
            'total_rows' => 999,
            'processed_rows' => 999,
            'uploaded_by' => $otherUploader->id,
        ]);

        $pusatResponse = $this->actingAs($pusat)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['11/2031', '10/2030'])
            ->assertDontSeeText('01/2021')
            ->assertDontSeeText('12/2099')
            ->assertSeeInOrder(['Triwulan 3 / 2031', 'Triwulan 2 / 2030'])
            ->assertDontSeeText('Triwulan 1 / 2021')
            ->assertDontSeeText('Triwulan 4 / 2099')
            ->assertSeeText('Menunggu')
            ->assertSeeText('Diproses')
            ->assertSeeText('Berhasil')
            ->assertSeeText('Gagal')
            ->assertSeeText('Selesai')
            ->assertSeeText('25 / 100 baris (25%)')
            ->assertSeeText('Kesalahan dashboard bulanan')
            ->assertSeeText('Kesalahan dashboard triwulan');

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $adminResponse = $this->actingAs($admin)->get(route('dashboard'))->assertOk();

        foreach ([$pusatResponse, $adminResponse] as $response) {
            $response->assertSeeTextInOrder([
                '11/2031', 'Berhasil Import',
                '10/2030', '25 / 100 baris (25%)', 'Belum tersedia',
                '09/2029',
                '08/2028', 'Kesalahan dashboard bulanan',
                '07/2027',
            ]);
        }
    }

    public function test_admin_dashboard_shows_each_satker_in_its_own_tab_with_center_sections(): void
    {
        $satkerPusdik = Satker::query()->create(['kode' => 'PUSDIK', 'nama' => 'Pusat Pendidikan']);
        $satkerPusluh = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $response = $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('PUSDIK')
            ->assertSeeText('PUSLUH')
            ->assertSeeText('Data Bulanan')
            ->assertSeeText('Data Triwulan')
            ->assertSee(route('monthly-data.index', ['satker_id' => $satkerPusdik->id]))
            ->assertSee(route('quarterly-data.index', ['satker_id' => $satkerPusluh->id]))
            ->assertDontSeeText('Satker terjangkau')
            ->assertDontSeeText('Alur kerja utama')
            ->assertDontSeeText('Status sistem');

        $this->assertSame(2, substr_count($response->getContent(), 'role="tabpanel"'));
        $this->assertSame(2, substr_count($response->getContent(), 'Belum ada data bulanan yang pernah diunggah.'));
        $this->assertSame(2, substr_count($response->getContent(), 'Belum ada data triwulan yang pernah diunggah.'));
    }

    public function test_viewer_dashboard_shows_four_monthly_sections_and_empty_states(): void
    {
        $this->createFourSatkers();
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $response = $this->actingAs($viewer)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['PUSLUH', 'PUSLAT', 'PUSDIK', 'PUSSS'])
            ->assertSeeInOrder(['Periode', 'Waktu upload', 'Aksi'])
            ->assertDontSeeText('Satker terjangkau')
            ->assertDontSeeText('Alur kerja utama')
            ->assertDontSeeText('Status sistem');

        $this->assertSame(4, substr_count($response->getContent(), 'data-viewer-satker-section'));
        $this->assertSame(4, substr_count($response->getContent(), 'Belum ada data bulanan yang berhasil masuk ke database.'));
    }

    public function test_viewer_dashboard_only_lists_successful_data_with_independent_pagination_and_view_links(): void
    {
        $satkers = $this->createFourSatkers();
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $uploader = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $templates = $satkers->mapWithKeys(function (Satker $satker) use ($uploader): array {
            $template = MonthlyTemplate::query()->create([
                'satker_id' => $satker->id,
                'version' => 1,
                'file_path' => "templates/{$satker->kode}.xlsx",
                'is_active' => true,
                'uploaded_by' => $uploader->id,
            ]);

            return [$satker->kode => $template];
        });

        foreach (range(1, 11) as $month) {
            MonthlySubmission::query()->forceCreate([
                'satker_id' => $satkers['PUSLUH']->id,
                'monthly_template_id' => $templates['PUSLUH']->id,
                'tahun' => 2026,
                'bulan' => $month,
                'status' => 'success',
                'total_rows' => 10,
                'processed_rows' => 10,
                'uploaded_by' => $uploader->id,
                'created_at' => now()->subMonths(11 - $month),
                'updated_at' => now()->subMonths(11 - $month),
            ]);
        }

        foreach (range(1, 11) as $month) {
            MonthlySubmission::query()->create([
                'satker_id' => $satkers['PUSLAT']->id,
                'monthly_template_id' => $templates['PUSLAT']->id,
                'tahun' => 2025,
                'bulan' => $month,
                'status' => 'success',
                'total_rows' => 10,
                'processed_rows' => 10,
                'uploaded_by' => $uploader->id,
            ]);
        }

        foreach ([
            ['kode' => 'PUSLUH', 'tahun' => 2099, 'bulan' => 12, 'status' => 'pending'],
            ['kode' => 'PUSDIK', 'tahun' => 2098, 'bulan' => 11, 'status' => 'failed'],
            ['kode' => 'PUSSS', 'tahun' => 2097, 'bulan' => 10, 'status' => 'processing'],
        ] as $submission) {
            MonthlySubmission::query()->create([
                'satker_id' => $satkers[$submission['kode']]->id,
                'monthly_template_id' => $templates[$submission['kode']]->id,
                'tahun' => $submission['tahun'],
                'bulan' => $submission['bulan'],
                'status' => $submission['status'],
                'uploaded_by' => $uploader->id,
            ]);
        }

        $firstPage = $this->actingAs($viewer)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['11/2026', '10/2026'])
            ->assertDontSeeText('01/2026')
            ->assertDontSeeText('12/2099')
            ->assertDontSeeText('11/2098')
            ->assertDontSeeText('10/2097')
            ->assertSee(route('monthly-data.index', [
                'satker_id' => $satkers['PUSLUH']->id,
                'tahun' => 2026,
                'bulan' => 11,
            ]));

        $firstPage->assertSee('pusluh_page=2', false)
            ->assertSee('puslat_page=2', false);

        $secondPage = $this->actingAs($viewer)->get(route('dashboard', [
            'pusluh_page' => 2,
            'puslat_page' => 1,
        ]))->assertOk()
            ->assertSeeText('01/2026')
            ->assertDontSeeText('11/2026');

        $secondPage->assertSee('puslat_page=1', false)
            ->assertSee('#pusluh', false);
    }

    private function createFourSatkers(): Collection
    {
        return collect([
            'PUSLUH' => 'Pusat Penyuluhan Kelautan dan Perikanan',
            'PUSLAT' => 'Pusat Pelatihan Kelautan dan Perikanan',
            'PUSDIK' => 'Pusat Pendidikan Kelautan dan Perikanan',
            'PUSSS' => 'Pusat Standarisasi dan Sertifikasi Sumber Daya Manusia Kelautan dan Perikanan',
        ])->map(fn (string $nama, string $kode) => Satker::query()->create(compact('kode', 'nama')));
    }
}
