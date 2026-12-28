@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag {{ $name }},</p>
    <p style="margin:0 0 16px;">der Verband für Demokratiebildung und Bibliotheken an Schulen e. V. lädt Sie ein, sich für das Vereinsportal zu registrieren. Über diesen Link legen Sie Ihr Konto selbst an und vergeben Ihr Passwort:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Konto registrieren</a></td></tr></table>
    <p style="margin:0 0 16px;">Der Link ist {{ $validDays }} Tage gültig und nur für Sie bestimmt. Geben Sie ihn nicht weiter. Wenn Sie die Nachricht nicht erwartet haben, ignorieren Sie sie.</p>
@endsection
