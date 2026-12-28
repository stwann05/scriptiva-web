<?php

namespace App\Support;

use App\Mail\WebinarProofRejectedMail;
use App\Models\WebinarOrder;
use App\Models\WebinarOrderEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class WebinarRejectionNotification
{
    /** A separate claim for each rejection keeps retries from overwriting previous decisions. */
    public function send(WebinarOrder $order, WebinarOrderEvent $event): string
    {
        $sender = WebinarInvoice::sender();
        $claim = DB::transaction(function () use ($order, $event, $sender) {
            $current = WebinarOrder::lockForUpdate()->findOrFail($order->id);
            $rejection = $current->events()->where('event', 'Bukti ditolak')->latest('id')->first();
            if ($current->status !== 'rejected' || ! $rejection || $rejection->id !== $event->id) {
                return 'stale';
            }
            if (! in_array($rejection->rejection_mail_status, [null, 'failed', 'not_sent'], true)) {
                return 'already_processed';
            }
            if (! $sender) {
                return 'not_configured';
            }
            $rejection->forceFill(['rejection_mail_status' => 'sending', 'rejection_mail_attempted_at' => now(), 'rejection_mail_from' => $sender->email])->save();

            return 'claimed';
        });

        if ($claim !== 'claimed') {
            return $claim;
        }

        // SMTP runs outside the order review transaction.
        $accepted = false;
        try {
            $order->refresh()->load('webinar');
            $url = rtrim((string) config('app.url'), '/').route('webinars.show', $order->webinar->slug, false).'#bukti';
            $accepted = (bool) Mail::mailer('webinar')->to($order->email)->send(new WebinarProofRejectedMail(
                $order, $sender->email, (string) config('webinar_mail.from_name'), $order->webinar->title, (string) $event->note, $url
            ));
        } catch (\Throwable $e) {
            logger()->warning('SMTP penolakan webinar belum terkonfirmasi', ['order_id' => $order->id, 'event_id' => $event->id, 'jenis' => get_class($e)]);
        }

        WebinarOrderEvent::whereKey($event->id)->update(['rejection_mail_status' => $accepted ? 'accepted' : 'failed', 'rejection_mail_sent_at' => $accepted ? now() : null]);

        return $accepted ? 'accepted' : 'failed';
    }
}
