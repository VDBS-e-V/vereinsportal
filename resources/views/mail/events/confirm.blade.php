@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Hallo {{ $name }},</p>
    <p style="margin:0 0 16px;">du hast dich für die Veranstaltung <strong>{{ $event->title }}</strong> angemeldet. Bitte bestätige deine E-Mail-Adresse, damit deine Anmeldung gilt:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Anmeldung bestätigen</a></td></tr></table>
    <p style="margin:0 0 16px;">Der Link ist {{ $hours }} Stunden gültig. Wenn du dich nicht angemeldet hast, ignoriere diese Nachricht.</p>
@endsection
