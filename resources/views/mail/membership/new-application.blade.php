@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">im VDBS-Portal wartet ein neuer Antrag auf Mitgliedschaft auf Ihre Entscheidung. Die Angaben sehen Sie nach der Anmeldung:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Antrag ansehen</a></td></tr></table>
    <p style="margin:0 0 16px;">Diese Nachricht enthält aus Datenschutzgründen keine Angaben zur Person.</p>
@endsection
