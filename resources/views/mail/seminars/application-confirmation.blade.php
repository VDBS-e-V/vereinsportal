@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag {{ $applicantName }},</p>
    <p style="margin:0 0 16px;">Sie haben sich für das Seminar <strong>{{ $seminar->title }}</strong> ({{ $seminar->type->label() }}) als Teamende:r beworben. Damit die Bewerbung zählt, bestätigen Sie bitte Ihre E-Mail-Adresse:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $confirmUrl }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Bewerbung bestätigen</a></td></tr></table>
    <p style="color:#475569;font-size:14px">Der Link gilt 24 Stunden. Haben Sie sich nicht beworben, ignorieren Sie diese Nachricht; dann passiert nichts.</p>
@endsection
