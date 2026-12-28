@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag {{ $name }},</p>
    <p style="margin:0 0 16px;">Sie wurden ins Portal des Verbands für Demokratiebildung und Bibliotheken an Schulen e. V. eingeladen. Über diesen Link legen Sie Ihr Passwort fest und melden sich an:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Einladung annehmen und Passwort festlegen</a></td></tr></table>
    <p style="margin:0 0 16px;">Der Link ist {{ $validDays }} Tage gültig. Wenn Sie die Einladung nicht erwartet haben, ignorieren Sie diese Nachricht.</p>
@endsection
