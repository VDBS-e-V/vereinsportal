@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">für das Seminar <strong>{{ $seminar->title }}</strong> ({{ $seminar->type->label() }}) suchen wir Teamende. Sie können sich im Portal bewerben.</p>
    <p style="margin:0 0 16px;">Schule: {{ $seminar->partner?->name ?? 'Großveranstaltung' }}@if ($seminar->partner?->city), {{ $seminar->partner->city }}@endif</p>
    @if ($seminar->sessions->isNotEmpty())
        <p style="margin:0 0 16px;">Termine:</p>
        <ul>@foreach ($seminar->sessions as $session)<li>{{ $session->period() }}@if ($session->placeName()), {{ $session->placeName() }}@endif</li>@endforeach</ul>
    @endif
    @if ($seminar->application_deadline)
        <p style="margin:0 0 16px;">Bewerbungen sind bis zum <strong>{{ $seminar->application_deadline->format('d.m.Y') }}</strong> möglich.</p>
    @endif
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Zu den Seminaren</a></td></tr></table>
@endsection
