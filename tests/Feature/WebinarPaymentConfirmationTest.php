<?php

namespace Tests\Feature;

use App\Models\AdminRole;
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

class WebinarPaymentConfirmationTest extends TestCase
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
        $this->post(route('webinars.proof'), ['code' => $o->code, 'email' => $o->email, 'proof' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();

        return [$w, $o->fresh()];
    }

    private function sender(): User
    {
        $sender = User::factory()->create(['role' => 'admin_webinar', 'is_active' => true, 'email' => 'webinar@example.test']);
        config(['webinar_mail.from_address' => $sender->email, 'webinar_mail.smtp.host' => 'smtp.example.test', 'webinar_mail.smtp.username' => $sender->email, 'webinar_mail.smtp.password' => 'test-only', 'webinar_mail.smtp.scheme' => 'smtp', 'mail.mailers.webinar' => ['transport' => 'array']]);
        DB::table('webinar_mail_settings')->where('id', 1)->update(['sender_user_id' => $sender->id]);

        return $sender;
    }

    private function login(User $user): void
    {
        $this->actingAs($user)->withSession(['admin_version' => 1]);
    }

    private function reviewData(WebinarOrder $o, string $decision = 'verified'): array
    {
        return ['decision' => $decision, 'note' => 'CATATAN INTERNAL ADMIN', 'proof_version' => hash('sha256', $o->fresh()->proof_path)];
    }

    public function test_verified_payment_sends_one_confirmation_using_order_snapshot_and_configured_sender(): void
    {
        [$w, $o] = $this->prepare();
        $sender = $this->sender();
        $supervisor = User::factory()->create(['role' => 'supervisor', 'is_active' => true]);
        $this->login($supervisor);
        $w->packages()->update(['price' => 999000]);
        $w->sessions()->update(['title' => 'Judul baru setelah transaksi']);
        $reviewUrl = route('admin.webinars.orders.review', [$w, $o]);
        $messages = Mail::mailer('webinar')->getSymfonyTransport()->messages();
        $this->assertCount(0, $messages);
        $this->patch($reviewUrl, array_replace($this->reviewData($o), ['proof_version' => str_repeat('a', 64)]))->assertSessionHasErrors('decision');
        $this->assertCount(0, $messages);
        $this->patch($reviewUrl, $this->reviewData($o))->assertSessionHasNoErrors()->assertRedirect()->assertSessionHas('status', 'Pembayaran terverifikasi. Email konfirmasi pembayaran diterima server email.');
        $event = $o->events()->where('event', 'Pembayaran diverifikasi')->sole();
        $this->assertSame('verified', $o->fresh()->status);
        $this->assertSame($supervisor->id, $o->fresh()->verified_by);
        $this->assertSame('accepted', $event->confirmation_mail_status);
        $this->assertSame($sender->email, $event->confirmation_mail_from);
        $this->assertNotNull($event->confirmation_mail_attempted_at);
        $this->assertNotNull($event->confirmation_mail_sent_at);
        $this->assertNull($event->rejection_mail_status);
        $this->assertSame('not_sent', $o->fresh()->invoice_mail_status);
        $this->assertCount(1, $messages);
        $raw = $messages->first()->getOriginalMessage();
        $this->assertSame($sender->email, $raw->getFrom()[0]->getAddress());
        $this->assertSame($sender->email, $raw->getReplyTo()[0]->getAddress());
        $this->assertSame($o->email, $raw->getTo()[0]->getAddress());
        $this->assertSame('[Pembelian Berhasil] '.$o->code, $raw->getSubject());
        $this->assertCount(0, $raw->getAttachments());
        foreach ([html_entity_decode($raw->getHtmlBody(), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $raw->getTextBody()] as $body) {
            $this->assertStringContainsString($o->name, $body);
            $this->assertStringContainsString($o->items[0]['name'], $body);
            $this->assertStringContainsString($o->items[0]['sessions'][0]['title'], $body);
            $this->assertStringContainsString('Rp100.000', $body);
            $this->assertStringContainsString('Terverifikasi', $body);
            $this->assertStringNotContainsString('Rp999.000', $body);
            $this->assertStringNotContainsString('Judul baru setelah transaksi', $body);
            $this->assertStringNotContainsString('CATATAN INTERNAL ADMIN', $body);
        }
        $this->get(route('admin.webinars.orders.show', [$w, $o]))->assertOk()->assertSee('Email konfirmasi pembayaran: Diterima server email')->assertDontSee('Kirim email konfirmasi pembayaran');
        $this->patch($reviewUrl, $this->reviewData($o))->assertSessionHasErrors('decision');
        $this->post(route('admin.webinars.orders.confirmation_email', [$w, $o, $event]), ['confirm_payment_email' => 1])->assertSessionHas('status', 'Email konfirmasi sudah diterima server email atau sedang diproses.');
        $this->assertCount(1, $messages);
    }

    public function test_failed_smtp_keeps_payment_verified_and_manual_retry_can_succeed(): void
    {
        [$w, $o] = $this->prepare();
        $sender = $this->sender();
        $this->login($sender);
        $manager = Mail::getFacadeRoot();
        Mail::shouldReceive('mailer')->with('webinar')->once()->andThrow(new \RuntimeException('Simulated failure'));
        $this->patch(route('admin.webinars.orders.review', [$w, $o]), $this->reviewData($o))->assertSessionHasNoErrors()->assertRedirect();
        $event = $o->events()->where('event', 'Pembayaran diverifikasi')->sole();
        $this->assertSame('verified', $o->fresh()->status);
        $this->assertSame('failed', $event->confirmation_mail_status);
        $this->assertNull($event->confirmation_mail_sent_at);
        $this->get(route('admin.webinars.orders.show', [$w, $o]))->assertOk()->assertSee('Email konfirmasi pembayaran: Belum terkonfirmasi')->assertSee('Kirim email konfirmasi pembayaran');
        Mail::swap($manager);
        $url = route('admin.webinars.orders.confirmation_email', [$w, $o, $event]);
        $this->post($url)->assertSessionHasErrors('confirm_payment_email');
        $this->post($url, ['confirm_payment_email' => 1])->assertSessionHas('status', 'Email konfirmasi pembayaran diterima server email.');
        $this->assertSame('accepted', $event->fresh()->confirmation_mail_status);
        $this->assertCount(1, Mail::mailer('webinar')->getSymfonyTransport()->messages());
    }

    public function test_previous_verified_orders_can_be_notified_and_role_access_is_enforced(): void
    {
        [$w, $o] = $this->prepare();
        $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $this->login($admin);
        // Simulates a verified order whose confirmation has not been configured or sent.
        $this->patch(route('admin.webinars.orders.review', [$w, $o]), $this->reviewData($o))->assertSessionHasNoErrors()->assertRedirect();
        $event = $o->events()->where('event', 'Pembayaran diverifikasi')->sole();
        $this->assertNull($event->confirmation_mail_status);
        $this->assertSame('verified', $o->fresh()->status);
        $sender = $this->sender();
        $url = route('admin.webinars.orders.confirmation_email', [$w, $o, $event]);
        AdminRole::create(['key' => 'webinar_viewer', 'name' => 'Viewer Webinar', 'permissions' => ['webinar.participants']]);
        $viewer = User::factory()->create(['role' => 'webinar_viewer', 'is_active' => true]);
        $this->login($viewer);
        $this->get(route('admin.webinars.orders.show', [$w, $o]))->assertOk()->assertSee('Email konfirmasi pembayaran: Belum dikirim')->assertDontSee('Kirim email konfirmasi pembayaran');
        $this->post($url, ['confirm_payment_email' => 1])->assertForbidden();
        $this->login($sender);
        $this->get(route('admin.webinars.orders.show', [$w, $o]))->assertOk()->assertSee('Kirim email konfirmasi pembayaran');
        $other = Webinar::create(['title' => 'Kelas lain', 'slug' => 'kelas-lain']);
        $this->post(route('admin.webinars.orders.confirmation_email', [$other, $o, $event]), ['confirm_payment_email' => 1])->assertNotFound();
        $otherOrder = $o->replicate();
        $otherOrder->code = 'RC-OTHER';
        $otherOrder->save();
        $this->post(route('admin.webinars.orders.confirmation_email', [$w, $otherOrder, $event]), ['confirm_payment_email' => 1])->assertNotFound();
        $this->post(route('admin.webinars.orders.confirmation_email', [$w, $o, $o->events()->first()]), ['confirm_payment_email' => 1])->assertNotFound();
        $this->post($url, ['confirm_payment_email' => 1])->assertSessionHas('status', 'Email konfirmasi pembayaran diterima server email.');
        $this->assertSame('accepted', $event->fresh()->confirmation_mail_status);
        $this->assertCount(1, Mail::mailer('webinar')->getSymfonyTransport()->messages());
    }

    public function test_unverified_orders_and_rejections_never_send_payment_success_email(): void
    {
        [$w, $o] = $this->prepare();
        $sender = $this->sender();
        $this->login($sender);
        $this->post(route('admin.webinars.orders.confirmation_email', [$w, $o, $o->events()->first()]), ['confirm_payment_email' => 1])->assertNotFound();
        $messages = Mail::mailer('webinar')->getSymfonyTransport()->messages();
        $this->assertCount(0, $messages);
        $this->patch(route('admin.webinars.orders.review', [$w, $o]), $this->reviewData($o, 'rejected'))->assertSessionHasNoErrors();
        $event = $o->events()->where('event', 'Bukti ditolak')->sole();
        $this->assertNull($event->confirmation_mail_status);
        $this->assertSame('accepted', $event->rejection_mail_status);
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('[Bukti Pembayaran Ditolak]', $messages->first()->getOriginalMessage()->getSubject());
        $this->post(route('admin.webinars.orders.confirmation_email', [$w, $o, $event]), ['confirm_payment_email' => 1])->assertNotFound();
        $this->assertCount(1, $messages);
    }
}
