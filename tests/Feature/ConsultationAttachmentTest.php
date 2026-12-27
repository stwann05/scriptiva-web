<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConsultationAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $role = 'telemarketing'): void
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => true, 'access_version' => 1]);
        $this->withoutVite()->actingAs($user)->withSession(['admin_version' => 1]);
    }

    public function test_manual_client_can_have_multiple_private_attachments(): void
    {
        Storage::fake('local');
        $this->login();
        $this->get(route('admin.consultations.create'))->assertOk()->assertSee('attachments[]', false)
            ->assertSee('multiple', false);

        $this->post(route('admin.consultations.store'), [
            'name' => 'Klien Contoh',
            'whatsapp' => '081234567890',
            'attachments' => [
                UploadedFile::fake()->create('proposal.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
                UploadedFile::fake()->create('data.xlsx', 30, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
                UploadedFile::fake()->create('pedoman.pdf', 40, 'application/pdf'),
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $client = Consultation::sole();
        $this->assertSame('baru', $client->status);
        $this->assertDatabaseCount('consultation_attachments', 3);
        foreach ($client->attachments as $attachment) {
            Storage::disk('local')->assertExists($attachment->path);
            $this->get(route('admin.consultations.attachments.download', [$client, $attachment]))
                ->assertOk()->assertDownload($attachment->original_name);
        }
        Storage::disk('local')->assertExists($client->attachments->first()->path);
        $this->get(route('admin.consultations.show', $client))->assertOk()
            ->assertSee('proposal.docx')->assertSee('data.xlsx')->assertSee('pedoman.pdf');
    }

    public function test_wrong_file_extension_or_content_rejects_whole_client(): void
    {
        Storage::fake('local');
        $this->login();
        $this->post(route('admin.consultations.store'), [
            'name' => 'Klien Contoh',
            'whatsapp' => '081234567890',
            'attachments' => [
                UploadedFile::fake()->create('valid.pdf', 10, 'application/pdf'),
                UploadedFile::fake()->create('script.php', 5, 'text/plain'),
                UploadedFile::fake()->create('fake.pdf', 5, 'text/plain'),
            ],
        ])->assertSessionHasErrors(['attachments.1', 'attachments.2']);
        $this->assertDatabaseCount('consultations', 0);
        $this->assertDatabaseCount('consultation_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_oversized_file_and_too_many_files_are_rejected(): void
    {
        Storage::fake('local');
        $this->login();
        $this->post(route('admin.consultations.store'), [
            'name' => 'Klien Contoh', 'whatsapp' => '081234567890',
            'attachments' => [UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf')],
        ])->assertSessionHasErrors('attachments.0');

        $this->post(route('admin.consultations.store'), [
            'name' => 'Klien Contoh', 'whatsapp' => '081234567890',
            'attachments' => array_map(fn ($i) => UploadedFile::fake()->create("file-$i.pdf", 1, 'application/pdf'), range(1, 11)),
        ])->assertSessionHasErrors('attachments');

        $this->assertDatabaseCount('consultations', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_attachment_requires_auth_and_matching_consultation(): void
    {
        Storage::fake('local');
        $client = Consultation::create(['name' => 'Klien A', 'whatsapp' => '6281234567890']);
        $other = Consultation::create(['name' => 'Klien B', 'whatsapp' => '6281234567891']);
        $attachment = $client->attachments()->create([
            'original_name' => 'private.pdf', 'path' => 'consultation-attachments/private.pdf', 'size' => 4,
        ]);
        Storage::disk('local')->put($attachment->path, 'test');

        $this->get(route('admin.consultations.attachments.download', [$client, $attachment]))
            ->assertRedirect(route('admin.login'));
        $this->login('operasional');
        $this->get(route('admin.consultations.attachments.download', [$other, $attachment]))->assertNotFound();
        $this->get(route('admin.consultations.attachments.download', [$client, $attachment]))->assertDownload('private.pdf');
    }

    public function test_list_quick_download_is_visible_only_for_running_clients(): void
    {
        Storage::fake('local');
        $this->login('operasional');

        $running = Consultation::create(['name' => 'Klien berjalan', 'whatsapp' => '6281234567890', 'status' => 'berjalan']);
        $new = Consultation::create(['name' => 'Klien baru', 'whatsapp' => '6281234567891', 'status' => 'baru']);
        $finished = Consultation::create(['name' => 'Klien selesai', 'whatsapp' => '6281234567892', 'status' => 'selesai']);
        $empty = Consultation::create(['name' => 'Klien tanpa file', 'whatsapp' => '6281234567893', 'status' => 'berjalan']);

        $runningFiles = [];
        foreach (['proposal.pdf', 'data.xlsx'] as $name) {
            $runningFiles[] = $running->attachments()->create([
                'original_name' => $name, 'path' => 'consultation-attachments/'.$name, 'size' => 4,
            ]);
            Storage::disk('local')->put('consultation-attachments/'.$name, 'test');
        }

        $newAttachment = $new->attachments()->create([
            'original_name' => 'baru.pdf', 'path' => 'consultation-attachments/baru.pdf', 'size' => 4,
        ]);
        $finishedAttachment = $finished->attachments()->create([
            'original_name' => 'selesai.pdf', 'path' => 'consultation-attachments/selesai.pdf', 'size' => 4,
        ]);

        $page = $this->get(route('admin.consultations.index'))->assertOk()
            ->assertSee('Unduh file (2)')->assertSee('Belum ada file')
            ->assertDontSee(route('admin.consultations.attachments.download', [$new, $newAttachment]), false)
            ->assertDontSee(route('admin.consultations.attachments.download', [$finished, $finishedAttachment]), false);

        foreach ($runningFiles as $file) {
            $url = route('admin.consultations.attachments.download', [$running, $file]);
            $page->assertSee($url, false);
            $this->get($url)->assertDownload($file->original_name);
        }
    }

    public function test_archiving_a_consultation_preserves_its_attachments(): void
    {
        Storage::fake('local');
        $this->login('supervisor');
        $client = Consultation::create(['name' => 'Klien', 'whatsapp' => '6281234567890']);
        $attachment = $client->attachments()->create([
            'original_name' => 'private.pdf', 'path' => 'consultation-attachments/private.pdf', 'size' => 4,
        ]);
        Storage::disk('local')->put($attachment->path, 'test');

        $this->delete(route('admin.consultations.destroy', $client))->assertRedirect();
        $this->assertSoftDeleted($client);
        $this->assertModelExists($attachment);
        Storage::disk('local')->assertExists($attachment->path);
        $this->get(route('admin.consultations.attachments.download', [$client, $attachment]))->assertNotFound();
        $this->patch(route('admin.consultations.restore', $client->id))->assertRedirect();
        $this->assertNotSoftDeleted($client);
        $this->get(route('admin.consultations.attachments.download', [$client, $attachment]))->assertDownload('private.pdf');
    }
}
