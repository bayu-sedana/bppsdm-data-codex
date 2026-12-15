<?php

namespace Tests\Feature;

use App\Models\Satker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationAndRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'satker.scope'])->get('/_tests/satker/{satker}', fn () => 'OK');
    }

    public function test_active_user_can_login_and_inactive_user_cannot(): void
    {
        $active = User::factory()->create([
            'email' => 'active@example.test',
            'password' => Hash::make('secret-pass'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->post('/login', ['email' => $active->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($active);

        auth()->logout();
        $inactive = User::factory()->create([
            'email' => 'inactive@example.test',
            'password' => Hash::make('secret-pass'),
            'role' => 'viewer',
            'is_active' => false,
        ]);

        $this->post('/login', ['email' => $inactive->email, 'password' => 'secret-pass'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_middleware_limits_each_protected_area(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $pusat = User::factory()->create(['role' => 'pusat', 'is_active' => true]);
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->actingAs($admin)->get('/admin-area')->assertOk();
        $this->actingAs($pusat)->get('/admin-area')->assertForbidden();
        $this->actingAs($pusat)->get('/pusat-area')->assertOk();
        $this->actingAs($viewer)->get('/viewer-area')->assertOk();
        $this->actingAs($viewer)->get('/pusat-area')->assertForbidden();
    }

    public function test_pusat_user_is_limited_to_its_own_satker(): void
    {
        $ownSatker = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);
        $otherSatker = Satker::query()->create(['kode' => 'PUSLAT', 'nama' => 'Pusat Pelatihan']);
        $pusat = User::factory()->create([
            'satker_id' => $ownSatker->id,
            'role' => 'pusat',
            'is_active' => true,
        ]);

        $this->actingAs($pusat)->get('/_tests/satker/'.$ownSatker->id)->assertOk();
        $this->actingAs($pusat)->get('/_tests/satker/'.$otherSatker->id)->assertForbidden();
    }

    public function test_dashboard_navigation_matches_user_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSeeText('Pengguna')
            ->assertSeeText('Klien API')
            ->assertSee('href="'.route('admin.users.index').'"', false)
            ->assertSee('href="'.route('admin.api-clients.index').'"', false)
            ->assertDontSeeText('Pengguna & Klien API')
            ->assertSeeText('Data Triwulanan');

        $this->actingAs($viewer)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('href="'.route('admin.users.index').'"', false)
            ->assertDontSee('href="'.route('admin.api-clients.index').'"', false)
            ->assertDontSeeText('Data Triwulanan');
    }

    public function test_pusat_navigation_uses_data_management_dashboard_without_upload_sidebar_item(): void
    {
        $satker = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);
        $pusat = User::factory()->create([
            'satker_id' => $satker->id,
            'role' => 'pusat',
            'is_active' => true,
        ]);

        $this->actingAs($pusat)->get('/dashboard')
            ->assertOk()
            ->assertSeeText('Manajemen Data Bulanan')
            ->assertSeeText('Manajemen Data Triwulan')
            ->assertSee(route('monthly-data.index'))
            ->assertSee(route('quarterly-data.index'))
            ->assertDontSee('href="'.route('admin.users.index').'"', false)
            ->assertDontSee('href="'.route('admin.api-clients.index').'"', false)
            ->assertDontSeeText('Alur kerja utama')
            ->assertDontSeeText('Unggah Data');

        $this->actingAs($pusat)->get(route('monthly-data.index'))
            ->assertOk()
            ->assertSeeText('Template dan unggah data');
    }
}
