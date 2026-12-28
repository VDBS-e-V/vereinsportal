@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    @if ($kind === 'confirmed')
        <p style="margin:0 0 16px;">die Koordination hat Ihr Team für das Seminar <strong>{{ $seminar->title }}</strong> ({{ $seminar->type->label() }}) zusammengestellt: Sie sind dabei. Vielen Dank für Ihr Interesse!</p>
        <p style="margin:0 0 16px;">Schule: {{ $seminar->partner?->name ?? 'Großveranstaltung' }}@if ($seminar->partner?->city), {{ $seminar->partner->city }}@endif</p>
        @if ($seminar->sessions->isNotEmpty())
            <p style="margin:0 0 16px;">Termine:</p>
            <ul>@foreach ($seminar->sessions as $session)<li>{{ $session->period() }}@if ($session->location), {{ $session->location }}@endif</li>@endforeach</ul>
        @endif
        <p style="margin:0 0 16px;">Im Portal können Sie Ihre bestätigten Termine als Kalenderdatei herunterladen.</p>
    @elseif ($kind === 'days')
        <p style="margin:0 0 16px;">die Einsatztage für das Seminar <strong>{{ $seminar->title }}</strong> stehen fest. Schule: {{ $seminar->partner?->name ?? 'Großveranstaltung' }}@if ($seminar->partner?->city), {{ $seminar->partner->city }}@endif</p>
        <p style="margin:0 0 16px;">Ihre Tage:</p>
        <ul>@foreach ($myDays as $day)<li>{{ $day }}</li>@endforeach</ul>
        <p style="margin:0 0 16px;">Bitte melden Sie sich bei der Koordination, wenn sich an Ihren Tagen etwas ändert.</p>
    @elseif ($kind === 'cancelled')
        <p style="margin:0 0 16px;">Das Seminar <strong>{{ $seminar->title }}</strong> wurde abgesagt. Ihr Interesse bzw. Ihre Aufnahme ins Team ist damit hinfällig. Wir melden uns, wenn es einen neuen Termin gibt.</p>
    @else
        <p style="margin:0 0 16px;">Für das Seminar <strong>{{ $seminar->title }}</strong> haben wir das Team nach Kriterien wie Kompetenzen, Erfahrung und einer ausgewogenen Zusammensetzung zusammengestellt. Sie sind diesmal leider nicht dabei. Vielen Dank für Ihr Interesse, wir freuen uns auf die nächste Gelegenheit.</p>
    @endif
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Zu den Seminaren im Portal</a></td></tr></table>
@endsection
