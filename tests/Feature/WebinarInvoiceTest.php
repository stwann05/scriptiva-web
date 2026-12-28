<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Webinar;
use App\Models\WebinarOrder;
use Database\Seeders\ResearchClassSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WebinarInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function registration(): array
    {
        $this->withoutVite();
        $this->seed(ResearchClassSeeder::class);
        $w = Webinar::sole();
        $w->update(['is_published' => true, 'registration_open' => true]);
        $data = ['name' => 'Peserta Riset', 'email' => 'peserta@example.test', 'whatsapp' => '081234567890', 'study_program' => 'Ekonomi', 'education_level' => 's1', 'semester' => '8', 'packages' => [$w->packages()->where('tier', 'single')->first()->id], 'payment' => 'bca', 'consent' => '1'];

        return [$w, $data];
    }

    private function configureSender(): User
    {
        $sender = User::factory()->create(['role' => 'admin_webinar', 'is_active' => true, 'email' => 'webinar@example.test']);
        config(['webinar_mail.from_address' => $sender->email, 'webinar_mail.smtp.host' => 'smtp.example.test', 'webinar_mail.smtp.username' => $sender->email, 'webinar_mail.smtp.password' => 'test-only', 'webinar_mail.smtp.scheme' => 'smtp', 'mail.mailers.webinar' => ['transport' => 'array']]);
        DB::table('webinar_mail_settings')->where('id', 1)->update(['sender_user_id' => $sender->id]);

        return $sender;
    }

    public function test_invoice_contains_snapshot_and_sender_and_is_not_sent_twice(): void
    {
        [$w,$data] = $this->registration();
        $sender = $this->configureSender();
        $this->post(route('webinars.store', $w->slug), $data + ['total_amount' => 1])->assertSessionHasNoErrors()->assertSessionHas('invoice_status', 'accepted');
        $o = WebinarOrder::sole();
        $this->assertSame('accepted', $o->invoice_mail_status);
        $this->assertSame($sender->email, $o->invoice_mail_from);
        $messages = Mail::mailer('webinar')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $raw = $messages->first()->getOriginalMessage();
        $this->assertSame($sender->email, $raw->getFrom()[0]->getAddress());
        $this->assertSame($data['email'], $raw->getTo()[0]->getAddress());
        $this->assertStringContainsString($o->code, $raw->getSubject());
        $this->assertStringContainsString('Rp100.000', $raw->getHtmlBody());
        $this->assertStringContainsString($o->items[0]['sessions'][0]['title'], $raw->getHtmlBody());
        $this->assertStringContainsString($o->payment_method['number'], $raw->getTextBody());
        $this->actingAs($sender)->withSession(['admin_version' => 1]);
        $this->post(route('admin.webinars.orders.invoice', [$w, $o]), ['confirm_invoice' => 1])->assertRedirect();
        $this->assertCount(1, $messages);
    }

    public function test_failed_smtp_does_not_cancel_registration_and_retry_is_authorized(): void
    {
        [$w,$data] = $this->registration();
        $sender = $this->configureSender();
        $sender->update(['email' => 'changed@example.test']);
        $this->post(route('webinars.store', $w->slug), $data)->assertSessionHasNoErrors()->assertSessionHas('invoice_status', 'not_configured');
        $o = WebinarOrder::sole();
        $this->assertSame('not_sent', $o->invoice_mail_status);
        $sender->update(['email' => 'webinar@example.test']);
        $tele = User::factory()->create(['role' => 'telemarketing', 'is_active' => true]);
        $this->actingAs($tele)->withSession(['admin_version' => 1]);
        $this->post(route('admin.webinars.orders.invoice', [$w, $o]), ['confirm_invoice' => 1])->assertForbidden();
        $this->actingAs($sender->fresh())->withSession(['admin_version' => 1]);
        $this->post(route('admin.webinars.orders.invoice', [$w, $o]), ['confirm_invoice' => 1])->assertRedirect();
        $this->assertSame('accepted', $o->fresh()->invoice_mail_status);
    }

    public function test_smtp_exception_preserves_order(): void
    {
        [$w,$data] = $this->registration();
        $this->configureSender();
        Mail::shouldReceive('mailer')->with('webinar')->once()->andThrow(new \RuntimeException('Simulated transport failure'));
        $this->post(route('webinars.store', $w->slug), $data)->assertSessionHasNoErrors()->assertSessionHas('invoice_status', 'failed');
        $this->assertSame('failed', WebinarOrder::sole()->invoice_mail_status);
    }

    public function test_sender_can_only_be_selected_by_super_admin_and_must_match_smtp(): void
    {
        $this->withoutVite();
        $sender = $this->configureSender();
        $wrong = User::factory()->create(['role' => 'admin_webinar', 'is_active' => true, 'email' => 'wrong@example.test']);
        $this->actingAs($sender)->withSession(['admin_version' => 1]);
        $this->patch(route('admin.access.sender'), ['sender_user_id' => $wrong->id])->assertForbidden();
        $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $this->actingAs($admin)->withSession(['admin_version' => 1]);
        $this->patch(route('admin.access.sender'), ['sender_user_id' => $wrong->id])->assertSessionHasErrors('sender_user_id');
        $this->patch(route('admin.access.sender'), ['sender_user_id' => $sender->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('webinar_mail_settings', ['id' => 1, 'sender_user_id' => $sender->id]);
        $this->patch(route('admin.access.sender'), ['sender_user_id' => null])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('webinar_mail_settings', ['id' => 1, 'sender_user_id' => null]);
    }
}
