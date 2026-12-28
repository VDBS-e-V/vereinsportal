@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Hallo {{ $registration->name }},</p>
    <p style="margin:0 0 16px;">bald ist es so weit: <strong>{{ $event->title }}</strong> findet statt.</p>
    @if ($event->sessions->isNotEmpty())
        <ul>@foreach ($event->sessions as $session)<li>{{ $session->period() }}@if ($session->location ?? $event->location), {{ $session->location ?? $event->location }}@endif</li>@endforeach</ul>
    @endif
    <p style="margin:0 0 16px;">Dein Ticketcode: <strong style="font-size:18px;letter-spacing:2px;">{{ $registration->ticket() }}</strong></p>
    <p style="margin:0 0 16px;">Kannst du doch nicht kommen? Dann melde dich bitte ab, damit jemand anderes nachrücken kann:<br><a href="{{ $cancelUrl }}" style="color:#087749;text-decoration:underline;">Abmelden</a></p>
@endsection
