<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WhatsAppConsultationTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $role = 'telemarketing'): User
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => true, 'access_version' => 1]);
        $this->withoutVite()->actingAs($user)->withSession(['admin_version' => 1]);

        return $user;
    }

    public function test_manual_intake_defaults_to_baru_with_optional_fields(): void
    {
        Mail::fake();
        $user = $this->login();
        $this->get(route('admin.consultations.create'))->assertOk()->assertSee('Impor massal');
        $response = $this->post(route('admin.consultations.store'), [
            'name' => 'Klien Contoh',
            'whatsapp' => '+62 812-3456-7890',
            'status' => 'selesai', // Ignored: clients always begin as Baru.
            'source' => 'other',
        ])->assertSessionHasNoErrors();

        $client = Consultation::sole();
        $response->assertRedirect(route('admin.consultations.show', $client));
        $this->assertDatabaseHas('consultations', [
            'id' => $client->id, 'status' => 'baru', 'source' => 'whatsapp',
            'whatsapp' => '6281234567890', 'email' => null, 'level' => null,
            'message' => null, 'consented_at' => null,
        ]);
        $this->assertDatabaseHas('admin_activities', [
            'actor' => $user->id, 'event' => 'consultation.whatsapp.created', 'target' => (string) $client->id,
        ]);
        $this->get(route('admin.consultations.show', $client))->assertOk()->assertDontSee('mailto:');
        Mail::assertNothingOutgoing();
    }

    public function test_manual_intake_rejects_bad_number(): void
    {
        $this->login();
        $this->post(route('admin.consultations.store'), [
            'name' => 'Klien Contoh', 'whatsapp' => 'invalid',
        ])->assertSessionHasErrors('whatsapp');
        $this->assertDatabaseCount('consultations', 0);
    }

    public function test_csv_template_and_bulk_import(): void
    {
        Mail::fake();
        $this->login('operasional');
        $template = $this->get(route('admin.consultations.template'))->assertOk()
            ->assertDownload('template-klien-whatsapp.csv');
        $this->assertStringContainsString('nama;whatsapp;email;jenjang', $template->streamedContent());

        $csv = "\xEF\xBB\xBFnama;whatsapp;email;jenjang;kebutuhan\nKlien A;081234567890;;s1;\"Kebutuhan; khusus\"\nKlien B;81234567891;klien@example.test;;\n";
        $this->post(route('admin.consultations.import'), [
            'file' => UploadedFile::fake()->createWithContent('klien.csv', $csv),
        ])->assertRedirect(route('admin.consultations.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('consultations', 2);
        $this->assertDatabaseHas('consultations', ['name' => 'Klien A', 'status' => 'baru', 'source' => 'whatsapp', 'message' => 'Kebutuhan; khusus']);
        $this->assertDatabaseHas('consultations', ['name' => 'Klien B', 'whatsapp' => '6281234567891', 'level' => null]);
        Mail::assertNothingOutgoing();
    }

    public function test_invalid_csv_rejects_whole_batch(): void
    {
        $this->login();
        $this->post(route('admin.consultations.import'), [
            'file' => UploadedFile::fake()->createWithContent('klien.csv', "nama,whatsapp\nKlien A,081234567890\nKlien B,123\n"),
        ])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('consultations', 0);
    }

    public function test_legacy_batal_is_preserved_but_not_selectable(): void
    {
        $this->login('supervisor');
        $client = Consultation::create([
            'name' => 'Klien Lama', 'whatsapp' => '6281234567890', 'status' => 'batal',
        ]);
        $this->get(route('admin.consultations.index'))->assertOk()->assertSee('Batal (lama)')
            ->assertDontSee('status=batal');
        $this->get(route('admin.consultations.show', $client))->assertOk()
            ->assertSee('Batal (lama)')->assertDontSee('value="batal"', false);
        $this->put(route('admin.consultations.update', $client), ['status' => 'batal'])
            ->assertSessionHasErrors('status');
        $this->assertSame('batal', $client->fresh()->status);
        $this->put(route('admin.consultations.update', $client), ['status' => 'dihubungi'])
            ->assertRedirect();
        $this->assertSame('dihubungi', $client->fresh()->status);
    }

    public function test_guest_cannot_import_or_create(): void
    {
        $this->get(route('admin.consultations.create'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.consultations.import'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.consultations.store'))->assertRedirect(route('admin.login'));
    }
}
