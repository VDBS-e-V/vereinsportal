@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">zum Seminar <strong>{{ $seminar->number ? $seminar->number.' – ' : '' }}{{ $seminar->title }}</strong> würden wir uns über deine Rückmeldung freuen. Sie ist anonym und dauert wenige Minuten.</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">{{ $url }}</a></td></tr></table>
    @if ($closesOn)
        <p style="margin:0 0 16px;">Der Link ist bis zum {{ $closesOn }} geöffnet.</p>
    @endif
    <p style="margin:0 0 16px;">Vielen Dank!<br>dein Verband</p>
@endsection
