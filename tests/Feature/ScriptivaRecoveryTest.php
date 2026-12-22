<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ScriptivaRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_once_for_each_role(): void
    {
        foreach (['super_admin','supervisor','telemarketing','operasional'] as $role) {
            $user=User::factory()->create(['role'=>$role,'is_active'=>true,'access_version'=>1]);
            $input=['email'=>$user->email,'token'=>Password::createToken($user),
                'password'=>'Example!987654','password_confirmation'=>'Example!987654'];
            $this->post('/admin/reset-password',$input)->assertRedirect(route('admin.login'))->assertSessionHas('recovery_done');
            $this->assertTrue(Hash::check($input['password'],$user->fresh()->password));
            $this->post('/admin/reset-password',$input)->assertSessionHasErrors('email');
            $this->assertEquals(2,$user->fresh()->access_version);
            $this->assertDatabaseHas('admin_activities',['actor'=>$user->id,'event'=>'RESET_USER_PASSWORD']);
        }
    }

    public function test_inactive_and_missing_addresses_get_same_message(): void
    {
        Mail::shouldReceive('raw')->never();
        $user=User::factory()->create(['is_active'=>false]);
        foreach ([$user->email,'unknown@example.test'] as $address) {
            $this->post('/admin/lupa-password',['email'=>$address])->assertSessionHas('recovery_sent',true);
        }
    }

    public function test_link_sent_to_registered_email(): void
    {
        config(['app.url'=>'https://scriptiva.example']);
        $user=User::factory()->create(['is_active'=>true]);
        Mail::shouldReceive('raw')->once()->withArgs(function ($body,$send) use ($user) {
            $message=new \Illuminate\Mail\Message(new \Symfony\Component\Mime\Email());
            $send($message);
            $this->assertSame($user->email,$message->getSymfonyMessage()->getTo()[0]->getAddress());
            return str_contains($body,'https://scriptiva.example/admin/reset-password/');
        });
        $this->post('/admin/lupa-password',['email'=>$user->email])->assertSessionHas('recovery_sent');
    }

    public function test_old_actors_do_not_count(): void
    {
        $this->withoutVite();
        $user=User::factory()->create(['role'=>'super_admin','is_active'=>true]);
        \App\Http\Middleware\AdminAccess::record(998877,'Login');
        $this->actingAs($user)->withSession(['admin_version'=>1])->get('/admin/log-aktivitas')->assertOk()->assertViewHas('people',1);
    }
}