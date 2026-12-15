<?php

namespace Tests\Feature;

use App\Models\ApiClient;
use App\Models\Satker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SidebarNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_is_the_only_active_sidebar_menu_on_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertActiveSidebarLink($response, route('dashboard'));
    }

    public function test_monthly_pages_activate_monthly_data_menu(): void
    {
        $pusat = $this->createPusatUser();

        foreach ([route('monthly-data.index'), route('pusat.monthly-template.index')] as $url) {
            $response = $this->actingAs($pusat)->get($url)->assertOk();

            $this->assertActiveSidebarLink($response, route('monthly-data.index'));
            $this->assertInactiveSidebarLink($response, route('dashboard'));
        }
    }

    public function test_quarterly_pages_activate_quarterly_data_menu(): void
    {
        $pusat = $this->createPusatUser();

        foreach ([route('quarterly-data.index'), route('pusat.quarterly-template.index')] as $url) {
            $response = $this->actingAs($pusat)->get($url)->assertOk();

            $this->assertActiveSidebarLink($response, route('quarterly-data.index'));
            $this->assertInactiveSidebarLink($response, route('dashboard'));
        }
    }

    public function test_admin_pages_activate_their_matching_sidebar_menu(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $pages = [
            route('admin.users.index') => route('admin.users.index'),
            route('admin.api-clients.index') => route('admin.api-clients.index'),
            route('admin.wilayah.index') => route('admin.wilayah.index'),
            route('admin.templates.monthly.index') => route('admin.templates.monthly.index'),
            route('admin.templates.quarterly.index') => route('admin.templates.quarterly.index'),
            route('admin.monthly-schedule.index') => route('admin.monthly-schedule.index'),
            route('admin.kusuka-enrichment.index') => route('admin.kusuka-enrichment.index'),
        ];

        foreach ($pages as $url => $activeMenuUrl) {
            $response = $this->actingAs($admin)->get($url)->assertOk();

            $this->assertActiveSidebarLink($response, $activeMenuUrl);
        }
    }

    public function test_template_pages_use_separate_sidebar_links_without_tabs(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $monthlyIndex = route('admin.templates.monthly.index');
        $quarterlyIndex = route('admin.templates.quarterly.index');

        foreach ([$monthlyIndex, $quarterlyIndex] as $index) {
            $response = $this->actingAs($admin)->get($index)
                ->assertOk()
                ->assertSeeText('Template Data Bulanan')
                ->assertSeeText('Template Data Triwulan')
                ->assertDontSee('aria-label="Jenis template"', false);

            $this->assertSame(1, substr_count($response->getContent(), 'href="'.$monthlyIndex.'"'));
            $this->assertSame(1, substr_count($response->getContent(), 'href="'.$quarterlyIndex.'"'));
        }
    }

    public function test_account_modules_use_separate_sidebar_links_on_lists_and_forms(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $client = ApiClient::query()->create([
            'client_name' => 'Sistem uji',
            'username' => 'sistem_uji',
            'password' => 'password-uji',
        ]);
        $usersIndex = route('admin.users.index');
        $clientsIndex = route('admin.api-clients.index');
        $this->actingAs($admin);

        foreach ([$usersIndex, $clientsIndex] as $index) {
            $response = $this->get($index)->assertOk()->assertDontSeeText('Manajemen Akses');
            $this->assertSame(1, substr_count($response->getContent(), 'href="'.$usersIndex.'"'));
            $this->assertSame(1, substr_count($response->getContent(), 'href="'.$clientsIndex.'"'));
        }

        foreach ([
            route('admin.users.create') => $usersIndex,
            route('admin.users.edit', $admin) => $usersIndex,
            route('admin.api-clients.create') => $clientsIndex,
            route('admin.api-clients.edit', $client) => $clientsIndex,
        ] as $url => $index) {
            $this->assertActiveSidebarLink($this->get($url)->assertOk(), $index);
        }
    }

    private function createPusatUser(): User
    {
        $satker = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);

        return User::factory()->create([
            'satker_id' => $satker->id,
            'role' => 'pusat',
            'is_active' => true,
        ]);
    }

    private function assertActiveSidebarLink(TestResponse $response, string $url): void
    {
        $this->assertMatchesRegularExpression(
            $this->activeLinkPattern($url),
            $response->getContent(),
        );
        $this->assertSame(1, substr_count($response->getContent(), 'aria-current="page"'));
    }

    private function assertInactiveSidebarLink(TestResponse $response, string $url): void
    {
        $this->assertDoesNotMatchRegularExpression(
            '~<a href="'.preg_quote($url, '~').'"\s+class="[^"]*\bnav-link-active\b[^"]*"~',
            $response->getContent(),
        );
    }

    private function activeLinkPattern(string $url): string
    {
        return '~<a href="'.preg_quote($url, '~').'"\s+class="[^"]*\bnav-link-active\b[^"]*"\s+aria-current="page"\s*>~';
    }
}
