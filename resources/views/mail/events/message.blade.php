@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Hallo,</p>
    <div>{!! rich_text($body) !!}</div>
    <hr style="border:0;border-top:1px solid #cbd5e1">
    <p style="font-size:13px;color:#475569">Diese Nachricht betrifft die Veranstaltung <strong>{{ $event->title }}</strong>. <a href="{{ $url }}" style="color:#087749;text-decoration:underline;">Zur Veranstaltungsseite</a></p>
    <p style="font-size:13px;color:#475569">Verband für Demokratiebildung und Bibliotheken an Schulen e. V.</p>
@endsection
