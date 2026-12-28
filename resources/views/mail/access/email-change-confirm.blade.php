@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">für ein Konto im VDBS-Portal wurde {{ $newEmail }} als neue E-Mail-Adresse angegeben. Bestätigen Sie die Adresse über diesen Link:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">E-Mail-Adresse bestätigen</a></td></tr></table>
    <p style="margin:0 0 16px;">Der Link ist {{ $validHours }} Stunden gültig und nur nach der Anmeldung im Portal nutzbar. Wenn Sie das nicht veranlasst haben, ignorieren Sie diese Nachricht.</p>
@endsection
