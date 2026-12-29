<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Webinar;
use App\Models\WebinarOrder;
use Database\Seeders\ResearchClassSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebinarRejectionEmailTest extends TestCase
{
    use RefreshDatabase;

    private function prepare(): array
    {
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(ResearchClassSeeder::class);
        $w = Webinar::sole();
        $w->update(['is_published' => true, 'registration_open' => true]);
        $this->post(route('webinars.store', $w->slug), ['name' => 'Peserta Riset', 'email' => 'peserta@example.test', 'whatsapp' => '081234567890', 'study_program' => 'Ekonomi', 'education_level' => 's1', 'semester' => '8', 'packages' => [$w->packages()->where('tier', 'single')->first()->id], 'payment' => 'bca', 'consent' => '1'])->assertSessionHasNoErrors();
        $o = WebinarOrder::sole();
        $this->upload($o);

        return [$w, $o->fresh()];
    }

    private function upload(WebinarOrder $o): void
    {
        $this->post(route('webinars.proof'), ['code' => $o->code, 'email' => $o->email, 'proof' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
    }

    private function sender(): User
    {
        $sender = User::factory()->create(['role' => 'admin_webinar', 'is_active' => true, 'email' => 'webinar@example.test']);
        config(['webinar_mail.from_address' => $sender->email, 'webinar_mail.smtp.host' => 'smtp.example.test', 'webinar_mail.smtp.username' => $sender->email, 'webinar_mail.smtp.password' => 'test-only', 'webinar_mail.smtp.scheme' => 'smtp', 'mail.mailers.webinar' => ['transport' => 'array']]);
        DB::table('webinar_mail_settings')->where('id', 1)->update(['sender_user_id' => $sender->id]);

        return $sender;
    }

    private function review(Webinar $w, WebinarOrder $o, string $decision = 'rejected'): void
    {
        $this->patch(route('admin.webinars.orders.review', [$w, $o]), ['decision' => $decision, 'note' => 'Bukti pembayaran tidak valid <script>', 'proof_version' => hash('sha256', $o->fresh()->proof_path)])->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_rejection_sends_notice_to_participant_and_records_acceptance_once(): void
    {
        [$w, $o] = $this->prepare();
        $sender = $this->sender();
        $this->actingAs($sender)->withSession(['admin_version' => 1]);
        $this->review($w, $o);
        $event = $o->events()->where('event', 'Bukti ditolak')->sole();
        $this->assertSame('rejected', $o->fresh()->status);
        $this->assertSame('accepted', $event->rejection_mail_status);
        $this->assertSame($sender->email, $event->rejection_mail_from);
        $this->assertNotNull($event->rejection_mail_sent_at);
        $this->assertSame('not_sent', $o->fresh()->invoice_mail_status);
        $messages = Mail::mailer('webinar')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $raw = $messages->first()->getOriginalMessage();
        $this->assertSame($sender->email, $raw->getFrom()[0]->getAddress());
        $this->assertSame($sender->email, $raw->getReplyTo()[0]->getAddress());
        $this->assertSame($o->email, $raw->getTo()[0]->getAddress());
        $this->assertStringContainsString($o->code, $raw->getSubject());
        $this->assertStringContainsString('Bukti pembayaran tidak valid &lt;script&gt;', $raw->getHtmlBody());
        $this->assertStringContainsString('#bukti', $raw->getTextBody());
        $this->assertStringContainsString('Jangan melakukan transfer ulang', $raw->getTextBody());
        $this->get(route('admin.webinars.orders.show', [$w, $o]))->assertOk()->assertSee('Email penolakan: Diterima server email')->assertDontSee('Kirim email penolakan');
        $this->post(route('admin.webinars.orders.rejection_email', [$w, $o, $event]), ['confirm_rejection' => 1])->assertRedirect();
        $this->assertCount(1, $messages);
    }

    public function test_smtp_failure_preserves_rejection_and_retry_requires_authorization(): void
    {
        [$w, $o] = $this->prepare();
        $sender = $this->sender();
        $this->actingAs($sender)->withSession(['admin_version' => 1]);
        Mail::shouldReceive('mailer')->with('webinar')->twice()->andThrow(new \RuntimeException('Simulated transport failure'));
        $this->review($w, $o);
        $event = $o->events()->where('event', 'Bukti ditolak')->sole();
        $this->assertSame('rejected', $o->fresh()->status);
        $this->assertSame('failed', $event->rejection_mail_status);
        $url = route('admin.webinars.orders.rejection_email', [$w, $o, $event]);
        $this->get(route('admin.webinars.orders.show', [$w, $o]))->assertOk()->assertSee('Kirim email penolakan');
        $tele = User::factory()->create(['role' => 'telemarketing', 'is_active' => true]);
        $this->actingAs($tele)->withSession(['admin_version' => 1]);
        $this->post($url, ['confirm_rejection' => 1])->assertForbidden();
        $this->actingAs($sender)->withSession(['admin_version' => 1]);
        $this->post($url)->assertSessionHasErrors('confirm_rejection');
        $this->post($url, ['confirm_rejection' => 1])->assertRedirect();
        $this->assertSame('failed', $event->fresh()->rejection_mail_status);
    }

    public function test_previous_rejection_can_be_sent_manually_but_old_events_cannot_be_resent(): void
    {
        [$w, $o] = $this->prepare();
        $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $this->actingAs($admin)->withSession(['admin_version' => 1]);
        $this->review($w, $o);
        $event = $o->events()->where('event', 'Bukti ditolak')->sole();
        $this->assertNull($event->rejection_mail_status);
        $sender = $this->sender();
        $this->actingAs($sender)->withSession(['admin_version' => 1]);
        $url = route('admin.webinars.orders.rejection_email', [$w, $o, $event]);
        $other = Webinar::create(['title' => 'Kelas lain', 'slug' => 'kelas-lain']);
        $this->post(route('admin.webinars.orders.rejection_email', [$other, $o, $event]), ['confirm_rejection' => 1])->assertNotFound();
        $this->post(route('admin.webinars.orders.rejection_email', [$w, $o, $o->events()->first()]), ['confirm_rejection' => 1])->assertNotFound();
        $this->post($url, ['confirm_rejection' => 1])->assertRedirect();
        $this->assertSame('accepted', $event->fresh()->rejection_mail_status);
        $messages = Mail::mailer('webinar')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->upload($o);
        $this->post($url, ['confirm_rejection' => 1])->assertSessionHas('status', 'Penolakan ini tidak lagi berlaku. Periksa status terbaru pesanan.');
        $this->review($w, $o);
        $this->assertCount(2, $messages);
        $this->assertSame(2, $o->events()->where('event', 'Bukti ditolak')->where('rejection_mail_status', 'accepted')->count());
        $this->upload($o);
        $this->review($w, $o, 'verified');
        $this->assertCount(3, $messages);
        $this->assertStringContainsString('[Pembelian Berhasil]', $messages->last()->getOriginalMessage()->getSubject());
        $this->assertSame(2, $o->events()->where('event', 'Bukti ditolak')->where('rejection_mail_status', 'accepted')->count());
        $this->assertSame('verified', $o->fresh()->status);
    }
}
