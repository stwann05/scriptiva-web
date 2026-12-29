<?php

namespace App\Mail;

use App\Models\WebinarOrder;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class WebinarInvoiceMail extends Mailable
{
    public function __construct(public WebinarOrder $order, public string $senderEmail, public string $senderName, public string $classTitle, public string $registrationUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(from: new Address($this->senderEmail, $this->senderName), replyTo: [new Address($this->senderEmail, $this->senderName)], subject: '[Invoice #ResearchClass] '.$this->order->code);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.webinar.invoice', text: 'mail.webinar.invoice-text');
    }
}
