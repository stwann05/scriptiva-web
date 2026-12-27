<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true, 'access_version' => 1]);
    }

    private function login(User $user): void
    {
        $this->withoutVite()->actingAs($user)->withSession(['admin_version' => 1]);
    }

    public function test_project_lifecycle_and_permissions(): void
    {
        $manager = $this->user('supervisor');
        $owner = $this->user('operasional');
        $staff = $this->user('operasional');
        $unassigned = $this->user('operasional');
        $tele = $this->user('telemarketing');
        $client = Consultation::create(['name' => 'Klien', 'whatsapp' => '081234567890', 'status' => 'sepakat']);
        $new = Consultation::create(['name' => 'Baru', 'whatsapp' => '081234567891', 'status' => 'baru']);
        $data = ['consultation_id' => $client->id, 'title' => 'Proyek riset', 'owner_id' => $owner->id];
        $this->login($manager);
        $this->get(route('admin.projects.index'))->assertOk();
        $this->get(route('admin.projects.create'))->assertOk();
        $this->post(route('admin.projects.store'), array_replace($data, ['consultation_id' => $new->id]))->assertSessionHasErrors('consultation_id');
        $this->post(route('admin.projects.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $project = Project::sole();
        $this->post(route('admin.projects.store'), $data)->assertSessionHasErrors('consultation_id');
        $this->get(route('admin.projects.show', $project))->assertOk();
        $this->post(route('admin.projects.tasks.store', $project), ['title' => 'Analisis', 'assignee_id' => $staff->id])->assertSessionHasNoErrors();
        $task = $project->tasks()->sole();
        $this->get(route('admin.projects.show', $project))->assertOk();
        $this->patch(route('admin.projects.status', $project), ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->login($tele);
        $this->get(route('admin.projects.index'))->assertForbidden();
        $this->login($unassigned);
        $this->get(route('admin.projects.show', $project))->assertNotFound();
        $this->post(route('admin.projects.store'), $data)->assertForbidden();
        $this->login($owner);
        $this->get(route('admin.projects.show', $project))->assertOk();
        $this->patch(route('admin.projects.status', $project), ['status' => 'running'])->assertSessionHasNoErrors();
        $this->patch(route('admin.projects.status', $project), ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->patch(route('admin.projects.tasks.status', [$project, $task]), ['status' => 'done'])->assertForbidden();
        $this->login($staff);
        $this->get(route('admin.projects.show', $project))->assertOk();
        $this->patch(route('admin.projects.status', $project), ['status' => 'completed'])->assertForbidden();
        $this->patch(route('admin.projects.tasks.status', [$project, $task]), ['status' => 'done'])->assertSessionHasNoErrors();
        $this->assertSame(100, $project->fresh()->progress());
        $this->login($owner);
        $this->post(route('admin.projects.revisions.store', $project), ['description' => 'Periksa hasil'])->assertSessionHasNoErrors();
        $revision = $project->revisions()->sole();
        $this->patch(route('admin.projects.status', $project), ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->patch(route('admin.projects.revisions.resolve', [$project, $revision]))->assertSessionHasNoErrors();
        $this->patch(route('admin.projects.status', $project), ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('completed', $project->fresh()->status);
        $this->assertSame('sepakat', $client->fresh()->status);
        $this->assertGreaterThanOrEqual(6, $project->events()->count());
        $client->delete();
        $this->get(route('admin.projects.show', $project))->assertOk();
        $this->post(route('admin.projects.revisions.store', $project), ['description' => 'Revisi lagi'])->assertForbidden();
        $this->login($manager);
        $this->post(route('admin.projects.revisions.store', $project), ['description' => 'Revisi lagi'])->assertSessionHasNoErrors();
        $this->assertSame('revision', $project->fresh()->status);
    }

    public function test_legacy_running_client_and_cross_project_task_binding(): void
    {
        $manager = $this->user('super_admin');
        $owner = $this->user('operasional');
        $this->login($manager);
        $active = Consultation::create(['name' => 'Klien aktif', 'whatsapp' => '081234567892', 'status' => 'berjalan']);
        $archived = Consultation::create(['name' => 'Arsip', 'whatsapp' => '081234567893', 'status' => 'sepakat']);
        $archived->delete();
        $data = ['title' => 'Proyek', 'owner_id' => $owner->id];
        $this->post(route('admin.projects.store'), $data + ['consultation_id' => $archived->id])->assertNotFound();
        $this->post(route('admin.projects.store'), $data + ['consultation_id' => $active->id])->assertSessionHasNoErrors();
        $p = Project::sole();
        $otherClient = Consultation::create(['name' => 'Klien lain', 'whatsapp' => '081234567894', 'status' => 'sepakat']);
        $this->post(route('admin.projects.store'), $data + ['consultation_id' => $otherClient->id])->assertSessionHasNoErrors();
        $other = Project::where('id', '!=', $p->id)->firstOrFail();
        $t = $other->tasks()->create(['title' => 'Tugas', 'assignee_id' => $owner->id]);
        $this->patch(route('admin.projects.tasks.status', [$p, $t]), ['status' => 'done'])->assertNotFound();
        $this->assertSame('todo', $t->fresh()->status);
        $this->assertSame('berjalan', $active->fresh()->status);
    }
}
