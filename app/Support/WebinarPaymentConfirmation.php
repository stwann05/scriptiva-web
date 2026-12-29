<?php

namespace App\Support;

use App\Mail\WebinarPaymentConfirmedMail;
use App\Models\WebinarOrder;
use App\Models\WebinarOrderEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class WebinarPaymentConfirmation
{
    /** Send only after verification commits; manual retries use the same verified event. */
    public function send(WebinarOrder $order, WebinarOrderEvent $event): string
    {
        $sender = WebinarInvoice::sender();
        $claim = DB::transaction(function () use ($order, $event, $sender) {
            $current = WebinarOrder::lockForUpdate()->findOrFail($order->id);
            $verification = $current->events()->where('event', 'Pembayaran diverifikasi')->latest('id')->first();
            if ($current->status !== 'verified' || ! $verification || $verification->id !== $event->id) {
                return 'stale';
            }
            if (! in_array($verification->confirmation_mail_status, [null, 'not_sent', 'failed'], true)) {
                return 'already_processed';
            }
            if (! $sender) {
                return 'not_configured';
            }

            // A conditional update also protects the claim against concurrent retries.
            $claimed = WebinarOrderEvent::whereKey($verification->id)
                ->where(fn ($q) => $q->whereNull('confirmation_mail_status')->orWhereIn('confirmation_mail_status', ['not_sent', 'failed']))
                ->update(['confirmation_mail_status' => 'sending', 'confirmation_mail_attempted_at' => now(), 'confirmation_mail_from' => $sender->email]);

            return $claimed ? 'claimed' : 'already_processed';
        });

        if ($claim !== 'claimed') {
            return $claim;
        }

        $accepted = false;
        try {
            $order->refresh()->load('webinar');
            $accepted = (bool) Mail::mailer('webinar')->to($order->email)->send(new WebinarPaymentConfirmedMail(
                $order, $sender->email, (string) config('webinar_mail.from_name'), $order->webinar->title
            ));
        } catch (\Throwable $e) {
            logger()->warning('SMTP konfirmasi pembayaran webinar belum terkonfirmasi', ['order_id' => $order->id, 'event_id' => $event->id, 'jenis' => get_class($e)]);
        }

        WebinarOrderEvent::whereKey($event->id)->update(['confirmation_mail_status' => $accepted ? 'accepted' : 'failed', 'confirmation_mail_sent_at' => $accepted ? now() : null]);

        return $accepted ? 'accepted' : 'failed';
    }
}
