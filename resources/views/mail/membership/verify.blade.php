@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag {{ $name }},</p>
    <p style="margin:0 0 16px;">vielen Dank für deinen Antrag auf Mitgliedschaft im Verband für Demokratiebildung und Bibliotheken an Schulen e. V. Bitte bestätigen Sie deine E-Mail-Adresse, damit dein Konto im Portal aktiv wird:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">E-Mail-Adresse bestätigen</a></td></tr></table>
    <p style="margin:0 0 16px;">Der Link ist {{ $validHours }} Stunden gültig. Danach entscheidet der Vorstand über deinen Antrag. Wenn du den Antrag nicht gestellt haben, ignorieren Sie diese Nachricht.</p>
@endsection
