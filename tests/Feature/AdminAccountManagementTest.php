<?php

namespace Tests\Feature;

use App\Models\ApiClient;
use App\Models\Satker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_web_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $satker = Satker::query()->create(['kode' => 'PUSLUH', 'nama' => 'Pusat Penyuluhan']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Operator Baru',
            'email' => 'operator@example.test',
            'role' => 'pusat',
            'satker_id' => $satker->id,
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::query()->where('email', 'operator@example.test')->firstOrFail();
        $this->assertSame($satker->id, $user->satker_id);
        $this->assertTrue(Hash::check('password-baru', $user->password));

        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Viewer Baru',
            'email' => 'operator@example.test',
            'role' => 'viewer',
            'satker_id' => $satker->id,
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertSame('viewer', $user->role);
        $this->assertNull($user->satker_id);
        $this->assertFalse($user->is_active);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $user))->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_can_manage_api_clients_and_password_is_hashed(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->post(route('admin.api-clients.store'), [
            'client_name' => 'Sistem Monev',
            'username' => 'monev_client',
            'password' => 'super-secret-password',
            'password_confirmation' => 'super-secret-password',
            'is_active' => '1',
        ])->assertRedirect(route('admin.api-clients.index'));

        $client = ApiClient::query()->where('username', 'monev_client')->firstOrFail();
        $this->assertTrue(Hash::check('super-secret-password', $client->password));
        $this->assertTrue($client->is_active);

        $this->actingAs($admin)->put(route('admin.api-clients.update', $client), [
            'client_name' => 'Sistem Monev Baru',
            'username' => 'monev_client',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.api-clients.index'));

        $this->assertFalse($client->fresh()->is_active);
    }

    public function test_non_admin_cannot_access_account_management(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->actingAs($viewer)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.api-clients.index'))->assertForbidden();
    }
}
