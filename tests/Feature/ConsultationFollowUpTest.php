<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ConsultationFollowUpTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $role): void
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => true, 'access_version' => 1]);
        $this->withoutVite()->actingAs($user)->withSession(['admin_version' => 1]);
    }

    public static function roles(): array
    {
        return [
            ['telemarketing', 'baru', 'dihubungi'],
            ['telemarketing', 'dihubungi', 'sepakat'],
            ['telemarketing', 'berjalan', null],
            ['operasional', 'baru', null],
            ['operasional', 'sepakat', 'berjalan'],
            ['operasional', 'berjalan', 'selesai'],
            ['super_admin', 'baru', 'dihubungi'],
            ['supervisor', 'dihubungi', 'sepakat'],
            ['supervisor', 'selesai', null],
        ];
    }

    #[DataProvider('roles')]
    public function test_status_choices_and_backend_restrictions(string $role, string $initial, ?string $allowed): void
    {
        $this->login($role);
        $client = Consultation::create(['name' => 'Klien', 'whatsapp' => '6281234567890', 'status' => $initial]);

        $response = $this->get(route('admin.consultations.show', $client))->assertOk()
            ->assertSee('Tidak mengubah status');
        foreach (['baru', 'dihubungi', 'sepakat', 'berjalan', 'selesai', 'batal'] as $status) {
            $option = 'value="'.$status.'"';
            if ($status === $allowed) {
                $response->assertSee($option, false);
                continue;
            }
            $response->assertDontSee($option, false);
            $this->put(route('admin.consultations.update', $client), ['status' => $status])
                ->assertSessionHasErrors('status');
            $this->assertSame($initial, $client->fresh()->status);
            $this->withSession(['errors' => new \Illuminate\Support\ViewErrorBag]);
        }
        if ($allowed !== null) {
            $this->put(route('admin.consultations.update', $client), ['status' => $allowed])
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame($allowed, $client->fresh()->status);
            $this->assertDatabaseHas('consultation_histories', [
                'consultation_id' => $client->id, 'event' => 'status_changed',
                'from_status' => $initial, 'to_status' => $allowed,
            ]);
        }
    }

    public function test_notes_can_be_saved_without_changing_status(): void
    {
        $this->login('telemarketing');
        $client = Consultation::create(['name' => 'Klien', 'whatsapp' => '6281234567890', 'status' => 'berjalan']);

        $this->put(route('admin.consultations.update', $client), [
            'status' => '',
            'admin_notes' => 'Catatan terbaru',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('consultations', [
            'id' => $client->id,
            'status' => 'berjalan',
            'admin_notes' => 'Catatan terbaru',
        ]);
    }

    public function test_old_sepakat_remains_sepakat_and_berjalan_has_separate_filter(): void
    {
        $this->login('super_admin');
        $old = Consultation::create(['name' => 'Klien sepakat', 'whatsapp' => '6281234567890', 'status' => 'sepakat']);
        $running = Consultation::create(['name' => 'Klien berjalan', 'whatsapp' => '6281234567891', 'status' => 'berjalan']);

        $this->assertSame('Sepakat', Consultation::statusLabel($old->status));
        $this->assertSame('Berjalan', Consultation::statusLabel($running->status));
        $this->get(route('admin.consultations.index', ['status' => 'berjalan']))
            ->assertOk()->assertSee('Klien berjalan')->assertDontSee('Klien sepakat');
    }
}
