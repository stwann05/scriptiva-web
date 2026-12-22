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
            ['telemarketing', ['dihubungi', 'sepakat']],
            ['operasional', ['berjalan', 'selesai']],
            ['supervisor', ['dihubungi', 'sepakat', 'berjalan', 'selesai']],
            ['super_admin', ['dihubungi', 'sepakat', 'berjalan', 'selesai']],
        ];
    }

    #[DataProvider('roles')]
    public function test_status_choices_and_backend_restrictions(string $role, array $allowed): void
    {
        $this->login($role);
        $client = Consultation::create(['name' => 'Klien', 'whatsapp' => '6281234567890']);

        $response = $this->get(route('admin.consultations.show', $client))->assertOk()
            ->assertSee('Baru')->assertSee('Tidak mengubah status')
            ->assertDontSee('value="baru"', false)->assertDontSee('value="batal"', false);

        foreach (['dihubungi', 'sepakat', 'berjalan', 'selesai'] as $status) {
            $option = 'value="'.$status.'"';
            if (in_array($status, $allowed, true)) {
                $response->assertSee($option, false);
                $this->put(route('admin.consultations.update', $client), ['status' => $status])
                    ->assertRedirect()->assertSessionHasNoErrors();
                $this->assertSame($status, $client->fresh()->status);
            } else {
                $response->assertDontSee($option, false);
                $previous = $client->fresh()->status;
                $this->put(route('admin.consultations.update', $client), ['status' => $status])
                    ->assertSessionHasErrors('status');
                $this->assertSame($previous, $client->fresh()->status);
                $this->withSession(['errors' => new \Illuminate\Support\ViewErrorBag]);
            }
        }

        foreach (['baru', 'batal'] as $status) {
            $previous = $client->fresh()->status;
            $this->put(route('admin.consultations.update', $client), ['status' => $status])
                ->assertSessionHasErrors('status');
            $this->assertSame($previous, $client->fresh()->status);
            $this->withSession(['errors' => new \Illuminate\Support\ViewErrorBag]);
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
