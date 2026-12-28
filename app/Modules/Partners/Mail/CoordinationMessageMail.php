<?php

namespace App\Modules\Partners\Mail;

use App\Modules\Partners\Models\Partner;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Nachricht aus der Schulliste an die Koordination der Schule. Der Betreff nennt immer die Schule; Antworten gehen an die absendende Person. */
final class CoordinationMessageMail extends Mailable
{
    public function __construct(
        public readonly Partner $partner,
        public readonly string $topic,
        public readonly string $body,
        public readonly string $senderName,
        public readonly string $senderEmail,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Schule '.$this->partner->name.' · '.$this->topic,
            replyTo: [new Address($this->senderEmail, $this->senderName)],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.partners.coordination-message');
    }
}
