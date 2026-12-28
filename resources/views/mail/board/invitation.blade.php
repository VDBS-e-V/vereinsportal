@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">zur Sitzung „{{ $meeting->title }}“ laden wir Sie herzlich ein.</p>
    <p style="margin:0 0 16px;">
        <strong>Zeit:</strong> {{ $meeting->period() }}<br>
        @if (filled($meeting->location))<strong>Ort:</strong> {{ $meeting->location }}<br>@endif
        @if (filled($meeting->online_link))<strong>Videokonferenz:</strong> <a href="{{ $meeting->online_link }}" style="color:#087749;text-decoration:underline;">{{ $meeting->online_link }}</a><br>@endif
    </p>
    @if (filled($note))
        <p style="white-space: pre-line;">{{ $note }}</p>
    @endif
    @if (filled($agenda))
        <p style="margin:0 0 16px;"><strong>Tagesordnung</strong></p>
        <p style="white-space: pre-line;">{{ $agenda }}</p>
    @endif
    <p style="margin:0 0 16px;">Im Anhang finden Sie den Termin als Kalenderdatei. Alle Unterlagen stehen nach der Anmeldung im Portal: <a href="{{ $url }}" style="color:#087749;text-decoration:underline;">Sitzung ansehen</a></p>
@endsection
