@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">für dein Konto im VDBS-Portal wurde das Zurücksetzen des Passworts angefordert. Über diesen Link vergeben Sie ein neues Passwort:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Neues Passwort festlegen</a></td></tr></table>
    <p style="margin:0 0 16px;">Der Link ist {{ $validMinutes }} Minuten gültig. Wenn du das nicht angefordert haben, brauchen Sie nichts zu tun; dein Passwort bleibt unverändert.</p>
@endsection
