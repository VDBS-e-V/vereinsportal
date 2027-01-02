@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag {{ $name }},</p>
    <p style="margin:0 0 16px;">der Anmeldeschluss für <strong>{{ $event->title }}</strong> ist am <strong>{{ $event->registration_deadline->format('d.m.Y') }}</strong>.
        @if ($ownCount > 0) Von deiner Schule sind bisher {{ $ownCount }} Schülerinnen und Schüler angemeldet. @else Von deiner Schule ist bisher noch niemand angemeldet. @endif
        Sie können deine Liste im Portal hochladen oder ergänzen.</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Zur Veranstaltung im Portal</a></td></tr></table>
@endsection
