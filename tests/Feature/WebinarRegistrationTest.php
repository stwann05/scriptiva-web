<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Webinar;
use App\Models\WebinarOrder;
use Database\Seeders\ResearchClassSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebinarRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $role): void
    {
        $this->withoutVite()->actingAs(User::factory()->create(['role' => $role, 'is_active' => true, 'access_version' => 1]))->withSession(['admin_version' => 1]);
    }

    private function webinar(): Webinar
    {
        $this->seed(ResearchClassSeeder::class);

        return Webinar::sole();
    }

    private function payload(Webinar $w): array
    {
        return ['name' => 'Peserta Riset', 'email' => 'peserta@example.com', 'whatsapp' => '081234567890', 'study_program' => 'Ekonomi', 'education_level' => 's1', 'semester' => '8', 'packages' => [$w->packages()->where('tier', 'single')->first()->id], 'payment' => 'bca', 'consent' => '1'];
    }

    public function test_draft_publication_and_registration_price_snapshot(): void
    {
        $this->withoutVite();
        $w = $this->webinar();
        $this->seed(ResearchClassSeeder::class);
        $this->assertDatabaseCount('webinars', 1);
        $this->assertCount(8, $w->sessions);
        $this->assertCount(7, $w->packages);
        $this->get(route('webinars.index'))->assertOk()->assertDontSee($w->title);
        $this->get(route('webinars.show', $w->slug))->assertNotFound();
        $this->login('supervisor');
        $this->get(route('admin.webinars.index'))->assertOk();
        $this->get(route('admin.webinars.create'))->assertOk();
        $this->get(route('admin.webinars.show', $w))->assertOk();
        $this->patch(route('admin.webinars.update', $w), ['title' => $w->title, 'registration_open' => 1])->assertSessionHasErrors('registration_open');
        $this->patch(route('admin.webinars.update', $w), ['title' => $w->title, 'registration_open' => 1, 'is_published' => 1, 'banks' => $w->payment_methods])->assertSessionHasNoErrors();
        $this->get(route('webinars.index'))->assertOk()->assertSee($w->title);
        $this->get(route('webinars.show', $w->slug))->assertOk()->assertSee('Identitas peserta');
        $data = $this->payload($w);
        $mixed = array_replace($data, ['packages' => [$data['packages'][0], $w->packages()->where('tier', 'track')->first()->id]]);
        $this->post(route('webinars.store', $w->slug), $mixed)->assertSessionHasErrors('packages');
        $this->post(route('webinars.store', $w->slug), $data + ['total_amount' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $o = WebinarOrder::sole();
        $this->assertEquals(100000, $o->total_amount);
        $this->assertSame('6281234567890', $o->whatsapp);
        $this->assertCount(2, $o->items[0]['sessions']);
        $w->packages()->first()->update(['price' => 200000]);
        $this->assertEquals(100000, $o->fresh()->total_amount);
        $w->refresh()->update(['registration_open' => false]);
        $this->post(route('webinars.store', $w->slug), $data)->assertSessionHasErrors('packages');
        $this->assertDatabaseCount('webinar_orders', 1);
        $this->get(route('admin.webinars.orders.index', $w))->assertOk();
        $this->get(route('admin.webinars.orders.show', [$w, $o]))->assertOk();
        $this->get(route('admin.webinars.orders.export', $w))->assertOk();
    }

    public function test_proof_is_private_and_roles_and_stale_review_are_enforced(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        $w = $this->webinar();
        $w->update(['is_published' => true, 'registration_open' => true]);
        $this->post(route('webinars.store', $w->slug), $this->payload($w))->assertSessionHasNoErrors();
        $o = WebinarOrder::sole();
        $proof = fn () => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf');
        $upload = ['code' => $o->code, 'email' => $o->email];
        $this->post(route('webinars.proof'), array_replace($upload, ['email' => 'wrong@example.com', 'proof' => $proof()]))->assertSessionHasErrors('code');
        $this->post(route('webinars.proof'), $upload + ['proof' => $proof()])->assertSessionHasNoErrors();
        $o->refresh();
        $old = $o->proof_path;
        Storage::disk('local')->assertExists($old);
        $this->get(route('admin.webinars.orders.proof', [$w, $o]))->assertRedirect(route('admin.login'));
        foreach (['operasional', 'telemarketing'] as $role) {
            $this->login($role);
            $this->get(route('admin.webinars.index'))->assertForbidden();
            $this->get(route('admin.webinars.orders.index', $w))->assertForbidden();
            $this->get(route('admin.webinars.orders.proof', [$w, $o]))->assertForbidden();
            $this->patch(route('admin.webinars.orders.review', [$w, $o]), ['decision' => 'verified'])->assertForbidden();
        }
        $this->post(route('webinars.proof'), $upload + ['proof' => $proof()])->assertSessionHasNoErrors();
        $o->refresh();
        Storage::disk('local')->assertMissing($old);
        $this->login('super_admin');
        $this->get(route('admin.webinars.orders.proof', [$w, $o]))->assertOk();
        $this->get(route('admin.webinars.orders.show', [$w, $o]))->assertOk();
        $this->patch(route('admin.webinars.orders.review', [$w, $o]), ['decision' => 'verified', 'proof_version' => hash('sha256', $old)])->assertSessionHasErrors('decision');
        $this->patch(route('admin.webinars.orders.review', [$w, $o]), ['decision' => 'verified', 'proof_version' => hash('sha256', $o->proof_path)])->assertSessionHasNoErrors();
        $this->assertSame('verified', $o->fresh()->status);
        $this->post(route('webinars.proof'), $upload + ['proof' => $proof()])->assertSessionHasErrors('code');
    }

    public function test_cross_webinar_packages_and_proof_access_are_rejected(): void
    {
        $this->withoutVite();
        $w = $this->webinar();
        $w->update(['is_published' => true, 'registration_open' => true]);
        $other = Webinar::create(['title' => 'Kelas lain', 'slug' => 'kelas-lain']);
        $p = $other->packages()->create(['name' => 'Paket lain', 'tier' => 'single', 'price' => 1, 'session_ids' => [1, 2]]);
        $data = $this->payload($w);
        $this->post(route('webinars.store', $w->slug), array_replace($data, ['packages' => [$p->id]]))->assertSessionHasErrors('packages');
        $this->post(route('webinars.store', $w->slug), array_replace($data, ['name' => ['bad']]))->assertSessionHasErrors('name');
        $this->get(route('webinars.show', $w->slug))->assertOk();
        $this->post(route('webinars.store', $w->slug), $data)->assertSessionHasNoErrors();
        $o = WebinarOrder::sole();
        $this->login('supervisor');
        $this->get(route('admin.webinars.orders.show', [$other, $o]))->assertNotFound();
        $this->get(route('admin.webinars.orders.proof', [$other, $o]))->assertNotFound();
        $this->patch(route('admin.webinars.packages.update',[$w, $p]),['name' => 'X', 'tier' => 'single', 'price' => 1, 'session_ids' => [1, 2]])->assertNotFound();
    }
}
