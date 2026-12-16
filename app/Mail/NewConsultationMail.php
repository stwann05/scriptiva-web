<?php

namespace App\Mail;

use App\Models\Consultation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Notifikasi ke tim Scriptiva saat ada formulir konsultasi baru. */
class NewConsultationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Consultation $consultation) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Konsultasi Baru] '.$this->consultation->name.' — '.strtoupper($this->consultation->level),
            replyTo: [new Address($this->consultation->email, $this->consultation->name)],
        );
    }

    public function content(): Content
    {
        $this->consultation->loadMissing('service');

        return new Content(markdown: 'mail.consultation.new');
    }
}
