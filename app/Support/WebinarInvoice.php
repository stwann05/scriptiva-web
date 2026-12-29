<?php

namespace App\Support;

use App\Http\Middleware\AdminAccess;
use App\Mail\WebinarInvoiceMail;
use App\Models\User;
use App\Models\WebinarOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class WebinarInvoice
{
    public static function eligible(User $user): bool
    {
        return $user->is_active && AdminAccess::allows($user->role, 'admin.webinars.show') && filter_var($user->email, FILTER_VALIDATE_EMAIL);
    }

    public static function matchingEmail(User $user): bool
    {
        return strcasecmp($user->email, (string) config('webinar_mail.from_address')) === 0;
    }

    public static function configured(): bool
    {
        $smtp = config('webinar_mail.smtp');

        return filter_var(config('webinar_mail.from_address'), FILTER_VALIDATE_EMAIL)
            && filled($smtp['host'] ?? null) && filled($smtp['username'] ?? null) && filled($smtp['password'] ?? null)
            && in_array($smtp['scheme'] ?? null, ['smtp', 'smtps'], true)
            && strcasecmp((string) $smtp['username'], (string) config('webinar_mail.from_address')) === 0;
    }

    public static function sender(): ?User
    {
        $id = DB::table('webinar_mail_settings')->where('id', 1)->value('sender_user_id');
        $sender = $id ? User::find($id) : null;
        if (! self::configured() || ! $sender || ! self::eligible($sender) || ! self::matchingEmail($sender)) {
            return null;
        }

        return $sender;
    }

    /** Invoked only after the registration transaction has committed. */
    public function send(WebinarOrder $order, ?User $actor = null): string
    {
        $sender = self::sender();
        if (! $sender) {
            return 'not_configured';
        }

        // Claim once, so concurrent requests cannot send duplicate invoices.
        $claimed = WebinarOrder::whereKey($order->id)->whereIn('invoice_mail_status', ['not_sent', 'failed'])
            ->update(['invoice_mail_status' => 'sending', 'invoice_mail_attempted_at' => now(), 'invoice_mail_from' => $sender->email]);
        if (! $claimed) {
            return 'already_processed';
        }

        $accepted = false;
        try {
            $order->loadMissing('webinar');
            $url = rtrim((string) config('app.url'), '/').route('webinars.show', $order->webinar->slug, false).'#bukti';
            // Dedicated authenticated SMTP mailbox; never change global consultation or recovery mailer.
            $accepted = (bool) Mail::mailer('webinar')->to($order->email)->send(new WebinarInvoiceMail($order, $sender->email, (string) config('webinar_mail.from_name'), $order->webinar->title, $url));
        } catch (\Throwable $e) {
            logger()->warning('SMTP invoice webinar belum terkonfirmasi', ['order_id' => $order->id, 'jenis' => get_class($e)]);
        }

        DB::transaction(function () use ($order, $actor, $accepted) {
            WebinarOrder::whereKey($order->id)->update(['invoice_mail_status' => $accepted ? 'accepted' : 'failed', 'invoice_mail_sent_at' => $accepted ? now() : null]);
            $order->record($accepted ? 'Invoice diterima server email' : 'Pengiriman invoice belum terkonfirmasi', $actor);
        });

        return $accepted ? 'accepted' : 'failed';
    }
}
