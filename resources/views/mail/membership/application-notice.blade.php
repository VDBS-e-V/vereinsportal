@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">für diese E-Mail-Adresse wurde ein Antrag auf Mitgliedschaft im Verband für Demokratiebildung und Bibliotheken an Schulen e. V. gestellt. Wir konnten ihn nicht automatisch anlegen, weil zu deinen Angaben schon ein Eintrag besteht.</p>
    @if ($hasAccount)
        <p style="margin:0 0 16px;">du hast bereits ein Konto im Portal. Sie können sich <a href="{{ $loginUrl }}" style="color:#087749;text-decoration:underline;">hier anmelden</a>. Falls Sie dein Passwort vergessen haben, <a href="{{ $resetUrl }}" style="color:#087749;text-decoration:underline;">setzen Sie es hier zurück</a>.</p>
    @else
        <p style="margin:0 0 16px;">Bitte wenden dich an den Vorstand. Er kann dir einen Registrierungslink für ein Online-Konto senden. Die Kontaktmöglichkeiten finde <a href="{{ $contactUrl }}" style="color:#087749;text-decoration:underline;">hier</a>.</p>
    @endif
    <p style="margin:0 0 16px;">Wenn du den Antrag nicht gestellt haben, ignorieren Sie diese Nachricht.</p>
@endsection
