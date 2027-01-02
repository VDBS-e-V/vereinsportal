<?php

namespace App\Modules\Seminars\Mail;

use App\Modules\Seminars\Models\Seminar;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Team-Ausschreibung: Aufruf an Teamende, sich für ein ausgeschriebenes Seminar zu bewerben. */
final class SeminarPublishedMail extends Mailable
{
    public function __construct(public readonly Seminar $seminar, public readonly string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Neues Seminar: Bewerbung für '.$this->seminar->title);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.seminars.published');
    }
}
