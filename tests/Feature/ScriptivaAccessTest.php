<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScriptivaAccessTest extends TestCase
{
    use RefreshDatabase;

    private function loginAsRole(string $role): User
    {
        $user = User::factory()->create(['role'=>$role,'is_active'=>true,'access_version'=>1]);
        $this->withoutVite()->actingAs($user)->withSession(['admin_version'=>1]);
        return $user;
    }

    public function test_telemarketing_is_restricted(): void
    {
        $this->loginAsRole('telemarketing');
        $this->get('/admin')->assertOk()->assertSee('Ringkasan konsultasi')->assertDontSee('Manajemen Pengguna');
        $this->get('/admin/profil')->assertForbidden();
        $this->patch('/admin/profil')->assertForbidden();
        $this->post('/admin/profil/verifikasi')->assertForbidden();
        $this->get('/admin/konsultasi')->assertOk()->assertDontSee('Ekspor CSV');
        foreach (['artikel','pengguna','log-aktivitas','konsultasi/ekspor'] as $page) {
            $this->get('/admin/'.$page)->assertForbidden();
        }
        $this->assertDatabaseHas('admin_activities',['event'=>'Ditolak • admin.users.index']);
    }

    public function test_supervisor_can_read_but_not_change_accounts(): void
    {
        $actor = $this->loginAsRole('supervisor');
        $other = User::factory()->create();
        $this->get('/admin/pengguna')->assertOk();
        $this->get('/admin/log-aktivitas')->assertOk();
        $this->get('/admin/profil')->assertForbidden();
        $this->patch('/admin/profil')->assertForbidden();
        $this->post('/admin/profil/verifikasi')->assertForbidden();
        $this->post('/admin/pengguna')->assertForbidden();
        $this->patch('/admin/pengguna/'.$other->id)->assertForbidden();
    }

    public function test_operasional_has_same_access_as_supervisor(): void
    {
        $actor = $this->loginAsRole('operasional');
        $other = User::factory()->create();
        $this->get('/admin')->assertOk()->assertSee('Manajemen Pengguna')->assertDontSee('Profil Saya');
        $this->get('/admin/konsultasi')->assertOk()->assertSee('Ekspor CSV');
        $this->get('/admin/konsultasi/create')->assertOk();
        $this->get('/admin/artikel')->assertOk();
        $this->get('/admin/pengguna')->assertOk();
        $this->get('/admin/log-aktivitas')->assertOk();
        $this->get('/admin/profil')->assertForbidden();
        $this->patch('/admin/profil')->assertForbidden();
        $this->post('/admin/profil/verifikasi')->assertForbidden();
        $this->post('/admin/pengguna')->assertForbidden();
        $this->patch('/admin/pengguna/'.$other->id)->assertForbidden();
    }

    public function test_super_admin_retains_profile_access_and_can_create_operasional(): void
    {
        $this->loginAsRole('super_admin');
        $this->get('/admin/profil')->assertOk()->assertSee('Profil Saya');
        $this->post('/admin/pengguna', [
            'name' => 'Petugas Operasional',
            'username' => 'operasional1',
            'email' => 'operasional@example.test',
            'role' => 'operasional',
            'password' => 'ExamplePassword123',
            'password_confirmation' => 'ExamplePassword123',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['username'=>'operasional1','role'=>'operasional','is_active'=>true]);
    }

    public function test_admin_deactivates_another_user_only(): void
    {
        $actor = $this->loginAsRole('super_admin');
        $other = User::factory()->create(['is_active'=>true]);
        $data = ['role'=>'telemarketing','is_active'=>0];
        $this->patch('/admin/pengguna/'.$actor->id,$data)->assertForbidden();
        $this->patch('/admin/pengguna/'.$other->id,$data)->assertRedirect();
        $this->assertDatabaseHas('users',['id'=>$other->id,'is_active'=>false,'access_version'=>2]);
        $this->actingAs($other->fresh())->get('/admin/konsultasi')->assertRedirect(route('admin.login'));
    }

    public function test_disabled_account_cannot_login(): void
    {
        $user = User::factory()->create(['is_active'=>false,'password'=>'example-password']);
        $this->post('/admin/login',['email'=>$user->email,'password'=>'example-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
