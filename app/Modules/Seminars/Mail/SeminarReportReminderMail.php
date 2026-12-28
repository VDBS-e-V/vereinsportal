<?php

namespace App\Modules\Seminars\Mail;

use App\Modules\Seminars\Models\Seminar;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Erinnerung an die Seminarleitung: Der Bericht zum Seminar fehlt noch. */
final class SeminarReportReminderMail extends Mailable
{
    public function __construct(public readonly Seminar $seminar, public readonly string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bitte den Seminarbericht eintragen: '.$this->seminar->title);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.seminars.report-reminder');
    }
}
