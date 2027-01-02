@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag {{ $greetingName }},</p>
    <p style="margin:0 0 16px;">das Team für das Seminar <strong>{{ $seminar->number ? $seminar->number.' – ' : '' }}{{ $seminar->title }}</strong> ({{ $seminar->type->label() }}) steht. Hier die wichtigsten Angaben:</p>
    <p style="margin:0 0 16px;"><strong>Schule:</strong> {{ $seminar->partner->name }}@if ($seminar->partner->city), {{ $seminar->partner->city }}@endif</p>
    @if ($seminar->sessions->isNotEmpty())
        <p style="margin:0 0 16px;"><strong>Termine:</strong></p>
        <ul>@foreach ($seminar->sessions as $session)<li>{{ $session->period() }}@if ($session->placeName()), {{ $session->placeName() }}@endif</li>@endforeach</ul>
    @endif
    @if ($seminar->location_notes)
        <p style="margin:0 0 16px;"><strong>Ort und Hinweise:</strong> {{ $seminar->location_notes }}</p>
    @endif
    @if ($extraText)
        <div style="border-left:3px solid #94a3b8;padding-left:12px;margin:12px 0">{!! nl2br(e($extraText)) !!}</div>
    @endif
    <p style="margin:0 0 16px;"><strong>dein Team:</strong></p>
    <ul>
        @foreach ($team as $member)
            <li>{{ $member['name'] }}@if ($member['email']) – {{ $member['email'] }}@endif @if ($member['phone']), {{ $member['phone'] }}@endif</li>
        @endforeach
    </ul>
    <p style="color:#475569;font-size:14px">Kontaktdaten stehen nur bei Personen, die der Weitergabe zugestimmt haben.</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Zu den Seminaren</a></td></tr></table>
@endsection
