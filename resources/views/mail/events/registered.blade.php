@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Hallo {{ $registration->name }},</p>
    @if ($promoted)<p style="margin:0 0 16px;">gute Nachricht: Bei <strong>{{ $event->title }}</strong> ist ein Platz frei geworden, und du bist von der Warteliste nachgerückt. Deine Anmeldung ist jetzt bestätigt.</p>@else<p style="margin:0 0 16px;">deine Anmeldung für <strong>{{ $event->title }}</strong> ist bestätigt.</p>@endif
    <p style="margin:0 0 16px;">Dein Ticketcode: <strong style="font-size:18px;letter-spacing:2px;">{{ $registration->ticket() }}</strong><br>Bitte halte ihn am Veranstaltungstag bereit.</p>
    @if ($event->location)<p style="margin:0 0 16px;">Ort: {{ $event->location }}</p>@endif
    @if ($event->sessions->isNotEmpty())
        <p style="margin:0 0 16px;">Termine:</p>
        <ul>@foreach ($event->sessions as $session)<li>{{ $session->period() }}@if ($session->location), {{ $session->location }}@endif</li>@endforeach</ul>
    @endif
    <p style="margin:0 0 16px;">Für die Erlaubnis zur Teilnahme bist du selbst verantwortlich. An den Veranstaltungstagen führen wir Anwesenheitslisten. Danach kannst du dir hier eine Teilnahmebestätigung ausgeben lassen (mit Ticketcode und dieser E-Mail-Adresse):<br><a href="{{ $certificateUrl }}" style="color:#087749;text-decoration:underline;">{{ $certificateUrl }}</a></p>
    @if ($cancelUrl)<p style="margin:0 0 16px;">Kannst du doch nicht kommen? Melde dich bitte ab, damit jemand anderes nachrücken kann (deine Daten werden dann gelöscht): <a href="{{ $cancelUrl }}" style="color:#087749;text-decoration:underline;">Abmelden</a></p>@endif
@endsection
