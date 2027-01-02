@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">für dein Konto im Portal des Verbands für Demokratiebildung und Bibliotheken an Schulen e. V. wurde die Löschung beantragt. Das Konto ist ab sofort gesperrt und wird am {{ $until }} ({{ $graceDays }} Tage nach dem Antrag) endgültig gelöscht.</p>
    <p style="margin:0 0 16px;">Wenn du es sich anders überlegen, brechen Sie die Löschung bis dahin über diesen Link ab:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $cancelUrl }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Löschung abbrechen</a></td></tr></table>
    <p style="margin:0 0 16px;">Haben Sie die Löschung nicht beantragt, brechen Sie sie bitte ebenfalls ab und ändern Sie dein Passwort.</p>
@endsection
