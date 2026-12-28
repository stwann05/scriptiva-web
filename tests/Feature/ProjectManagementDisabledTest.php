<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProjectManagementDisabledTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_routes_and_menu_are_removed_while_webinar_remains_available(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true, 'access_version' => 1]);
        $this->actingAs($admin)->withSession(['admin_version' => 1]);

        $this->assertFalse(Route::has('admin.projects.index'));
        $this->assertFalse(Route::has('admin.projects.store'));
        $this->get('/admin/proyek')->assertNotFound();
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Proyek berjalan / revisi')->assertSee('Webinar / Kelas');
        $this->get(route('admin.webinars.index'))->assertOk();
    }
}
