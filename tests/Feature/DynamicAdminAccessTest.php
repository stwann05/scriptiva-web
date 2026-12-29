<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $role): User
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => true, 'access_version' => 1]);
        $this->withoutVite()->actingAs($user)->withSession(['admin_version' => 1]);

        return $user;
    }

    public function test_custom_role_creation_grant_and_revocation_are_super_admin_only(): void
    {
        $admin = $this->login('super_admin');
        $this->get(route('admin.access.index'))->assertOk()->assertSee('Admin Webinar');
        $this->post(route('admin.users.store'), [
            'name' => 'Keuangan', 'username' => 'finance01', 'email' => 'finance@example.test', 'role' => 'other', 'custom_role' => 'Keuangan',
            'password' => 'ExamplePassword123', 'password_confirmation' => 'ExamplePassword123',
        ])->assertSessionHasNoErrors();
        $role = AdminRole::where('name', 'Keuangan')->sole();
        $member = User::where('username', 'finance01')->sole();
        $this->assertSame($role->key, $member->role);
        $this->assertSame([], $role->permissions);
        $this->actingAs($member)->withSession(['admin_version' => 1]);
        $this->get('/admin')->assertOk()->assertDontSee('Konsultasi terbaru')->assertDontSee('Klien aktif')->assertDontSee('Webinar / Kelas');
        $this->get('/admin/webinar')->assertForbidden();
        $this->get('/admin/kelola-akses')->assertForbidden();
        $this->patch(route('admin.access.update', $role), ['permissions' => ['webinar.participants']])->assertForbidden();
        $this->post(route('admin.users.store'), ['role' => 'super_admin'])->assertForbidden();

        $this->actingAs($admin)->withSession(['admin_version' => 1]);
        $this->patch(route('admin.access.update', $role), ['permissions' => ['admin.users.store']])->assertSessionHasErrors('permissions.0');
        $this->patch(route('admin.access.update', $role), ['permissions' => ['webinar.export']])->assertSessionHasNoErrors();
        $this->assertContains('webinar.participants', $role->fresh()->permissions);
        $this->assertSame(2, (int) $member->fresh()->access_version);
        $this->actingAs($member->fresh())->withSession(['admin_version' => 1]);
        $this->get('/admin/webinar')->assertRedirect(route('admin.login'));
        $this->actingAs($member->fresh())->withSession(['admin_version' => 2]);
        $this->get('/admin/webinar')->assertOk()->assertDontSee('Tambah kelas');
        $this->get('/admin/webinar/create')->assertForbidden();
        $this->get('/admin/konsultasi')->assertForbidden();

        $this->actingAs($admin)->withSession(['admin_version' => 1]);
        $this->patch(route('admin.access.update', $role), ['permissions' => []])->assertSessionHasNoErrors();
        $this->actingAs($member->fresh())->withSession(['admin_version' => 3]);
        $this->get('/admin/webinar')->assertForbidden();
    }

    public function test_admin_webinar_is_isolated_and_dynamic_client_status_rules_remain_ordered(): void
    {
        $this->login('admin_webinar');
        $this->get('/admin/webinar')->assertOk();
        $this->get('/admin')->assertOk()->assertDontSee('Konsultasi terbaru')->assertDontSee('Pengunjung website');
        $this->get('/admin/artikel')->assertForbidden();
        $this->get('/admin/pengguna')->assertForbidden();
        $this->get('/admin/kelola-akses')->assertForbidden();

        $admin = $this->login('super_admin');
        $role = AdminRole::findOrFail('telemarketing');
        $this->patch(route('admin.access.update', $role), ['permissions' => ['clients.delivery']])->assertSessionHasNoErrors();
        $this->login('telemarketing');
        $c = Consultation::create(['name' => 'Klien', 'whatsapp' => '081234567890', 'status' => 'sepakat']);
        $this->put(route('admin.consultations.update', $c), ['status' => 'selesai'])->assertSessionHasErrors('status');
        $this->put(route('admin.consultations.update', $c), ['status' => 'berjalan'])->assertSessionHasNoErrors();
        $this->assertSame('berjalan', $c->fresh()->status);
        $this->assertDatabaseHas('admin_activities',['actor' => $admin->id, 'event' => 'Izin role diperbarui']);
    }
}
