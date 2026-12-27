<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClientManagementV2Test extends TestCase
{
    use RefreshDatabase;

    private function login(string $role = 'supervisor'): User
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => true, 'access_version' => 1]);
        $this->withoutVite()->actingAs($user)->withSession(['admin_version' => 1]);
        return $user;
    }

    private function client(string $phone = '081234567890'): Consultation
    {
        return Consultation::create(['name' => 'Klien Lama', 'whatsapp' => $phone]);
    }

    public function test_upgrade_preserves_legacy_numbers_status_notes_and_records_snapshot(): void
    {
        $migration = require database_path('migrations/2026_12_28_000001_upgrade_client_management.php');
        $migration->down();
        $id = DB::table('consultations')->insertGetId([
            'name' => 'Data sebelum V2', 'whatsapp' => '081234567890',
            'status' => 'sepakat', 'admin_notes' => 'Catatan lama',
            'created_at' => now()->subMonth(), 'updated_at' => now()->subWeek(),
        ]);
        $migration->up();
        $client = Consultation::findOrFail($id);
        $this->assertSame('081234567890', $client->whatsapp);
        $this->assertSame('6281234567890', $client->whatsapp_normalized);
        $this->assertSame('sepakat', $client->status);
        $this->assertSame('Catatan lama', $client->admin_notes);
        $snapshot = $client->histories()->sole();
        $this->assertSame('legacy_snapshot', $snapshot->event);
        $this->assertNull($snapshot->actor_id);
        $this->assertSame('sepakat', $snapshot->to_status);
        $this->assertSame('Catatan lama', $snapshot->note);
    }

    public function test_manual_duplicate_requires_confirmation_including_archived_records(): void
    {
        $this->login('telemarketing');
        $existing = $this->client();
        $existing->delete();
        $data = ['name' => 'Klien Baru', 'whatsapp' => '+62 812-3456-7890'];
        $this->post(route('admin.consultations.store'), $data)->assertSessionHasErrors('whatsapp');
        $this->assertDatabaseCount('consultations', 1);
        $this->post(route('admin.consultations.store'), $data + ['confirm_duplicate' => 1])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('consultations', 2);
        $this->assertDatabaseHas('consultations', ['name' => 'Klien Baru', 'whatsapp_normalized' => '6281234567890']);
    }

    public function test_edit_identity_is_validated_and_cannot_inject_status_or_notes(): void
    {
        $actor = $this->login('telemarketing');
        $client = $this->client();
        $other = $this->client('081234567891');
        $this->get(route('admin.consultations.edit', $client))->assertOk();
        $data = ['name' => 'Nama Baru', 'whatsapp' => $other->whatsapp, 'status' => 'selesai', 'admin_notes' => 'injected'];
        $this->patch(route('admin.consultations.identity', $client), $data)->assertSessionHasErrors('whatsapp');
        $this->assertSame('Klien Lama', $client->fresh()->name);
        $this->patch(route('admin.consultations.identity', $client), $data + ['confirm_duplicate' => 1])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru', $client->fresh()->name);
        $this->assertSame('baru', $client->fresh()->status);
        $this->assertNull($client->fresh()->admin_notes);
        $this->assertDatabaseHas('consultation_histories', [
            'consultation_id' => $client->id, 'event' => 'identity_updated', 'actor_id' => $actor->id,
        ]);
        $this->patch(route('admin.consultations.identity', $client), ['name' => 'Nama dikoreksi', 'whatsapp' => $other->whatsapp])
            ->assertSessionHasNoErrors(); // unchanged phone need not be confirmed again
    }

    public function test_csv_duplicates_inside_batch_are_atomic_and_require_confirmation(): void
    {
        $this->login();
        $csv = "nama,whatsapp\nAlya,081234567890\nBudi,+6281234567890\n";
        $upload = fn () => UploadedFile::fake()->createWithContent('klien.csv', $csv);
        $this->post(route('admin.consultations.import'), ['file' => $upload()])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('consultations', 0);
        $this->post(route('admin.consultations.import'), ['file' => $upload(), 'confirm_import_duplicates' => 1])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('consultations', 2);
    }

    public function test_notes_are_append_only_and_status_changes_are_atomic(): void
    {
        $actor = $this->login('telemarketing');
        $client = $this->client();
        $url = route('admin.consultations.update', $client);
        $this->put($url, ['admin_notes' => 'Kontak pertama', 'status' => 'dihubungi'])->assertSessionHasNoErrors();
        $this->put($url, ['admin_notes' => 'Kontak kedua', 'status' => 'sepakat'])->assertSessionHasNoErrors();
        $this->put($url, ['admin_notes' => 'Tidak boleh tersimpan', 'status' => 'dihubungi'])->assertSessionHasErrors('status');
        $this->assertSame('Kontak kedua', $client->fresh()->admin_notes);
        $this->assertSame('sepakat', $client->fresh()->status);
        $this->assertSame(2, $client->histories()->where('event', 'note_added')->count());
        $this->assertSame(2, $client->histories()->where('event', 'status_changed')->count());
        $this->assertDatabaseHas('consultation_histories', ['actor_id' => $actor->id, 'note' => 'Kontak pertama']);
        $this->assertDatabaseMissing('consultation_histories', ['note' => 'Tidak boleh tersimpan']);
    }

    public function test_add_replace_delete_attachments_and_enforce_parent_and_total_limit(): void
    {
        Storage::fake('local');
        $this->login('operasional');
        $client = $this->client();
        $other = $this->client('081234567891');
        $store = route('admin.consultations.attachments.store', $client);
        $pdf = fn ($name) => UploadedFile::fake()->create($name, 10, 'application/pdf');
        $this->post($store, ['attachments' => [$pdf('lama.pdf')]])->assertSessionHasNoErrors();
        $attachment = $client->attachments()->sole();
        $oldPath = $attachment->path;
        $this->patch(route('admin.consultations.attachments.update', [$other, $attachment]), ['attachment' => $pdf('wrong.pdf')])->assertNotFound();
        $this->patch(route('admin.consultations.attachments.update', [$client, $attachment]), ['attachment' => $pdf('baru.pdf')])->assertSessionHasNoErrors();
        $attachment->refresh();
        $this->assertSame('baru.pdf', $attachment->original_name);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($attachment->path);
        $this->post($store, ['attachments' => array_map(fn ($i) => $pdf("file-$i.pdf"), range(1, 10))])->assertSessionHasErrors('attachments');
        $this->assertSame(1, $client->attachments()->count());
        $this->delete(route('admin.consultations.attachments.destroy', [$other, $attachment]))->assertNotFound();
        $this->delete(route('admin.consultations.attachments.destroy', [$client, $attachment]))->assertRedirect();
        $this->assertModelMissing($attachment);
        Storage::disk('local')->assertMissing($attachment->path);
    }

    public function test_archive_excludes_client_and_preserves_history_and_permissions(): void
    {
        $this->login();
        $client = $this->client();
        $this->delete(route('admin.consultations.destroy', $client))->assertRedirect();
        $this->assertSoftDeleted($client);
        $this->get(route('admin.consultations.index'))->assertDontSee('Klien Lama');
        $this->get(route('admin.consultations.index', ['archived' => 1]))->assertSee('Klien Lama');
        $this->login('telemarketing');
        $this->get(route('admin.consultations.index', ['archived' => 1]))->assertForbidden();
        $this->patch(route('admin.consultations.restore', $client->id))->assertForbidden();
        $this->login('super_admin');
        $this->patch(route('admin.consultations.restore', $client->id))->assertRedirect();
        $this->assertNotSoftDeleted($client);
        $this->assertDatabaseHas('consultation_histories', ['consultation_id' => $client->id, 'event' => 'archived']);
        $this->assertDatabaseHas('consultation_histories', ['consultation_id' => $client->id, 'event' => 'restored']);
    }

    public function test_guest_and_telemarketing_cannot_perform_restricted_actions(): void
    {
        $client = $this->client();
        $attachment = $client->attachments()->create(['original_name' => 'test.pdf', 'path' => 'test.pdf', 'size' => 5]);
        $this->get(route('admin.consultations.edit', $client))->assertRedirect(route('admin.login'));
        $this->post(route('admin.consultations.attachments.store', $client))->assertRedirect(route('admin.login'));
        $this->login('telemarketing');
        $this->delete(route('admin.consultations.attachments.destroy', [$client, $attachment]))->assertForbidden();
        $this->delete(route('admin.consultations.destroy', $client))->assertForbidden();
        $this->assertNotSoftDeleted($client);
        $this->assertModelExists($attachment);
    }
}
