@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">das Seminar <strong>{{ $seminar->title }}</strong>@if ($seminar->number) ({{ $seminar->number }})@endif ist vorbei. Für {{ $open }} {{ $open === 1 ? 'Vertrag fehlt' : 'Verträge fehlen' }} noch der unterschriebene Scan.</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Zum Seminar im Portal</a></td></tr></table>
@endsection
