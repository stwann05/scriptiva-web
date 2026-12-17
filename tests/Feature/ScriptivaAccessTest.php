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
        $user = User::factory()->create(['role'=>$role,'is_active'=>true]);
        $this->withoutVite()->actingAs($user)->withSession(['admin_version'=>1]);
        return $user;
    }

    public function test_telemarketing_is_restricted(): void
    {
        $this->loginAsRole('telemarketing');
        $this->get('/admin')->assertOk()->assertSee('Ringkasan konsultasi')->assertDontSee('Manajemen Pengguna');
        $this->get('/admin/profil')->assertOk()->assertSee('Profil Saya');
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
        $this->post('/admin/pengguna')->assertForbidden();
        $this->patch('/admin/pengguna/'.$other->id)->assertForbidden();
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
