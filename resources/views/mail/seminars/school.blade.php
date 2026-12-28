@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    @if ($kind === 'request')
        <p style="margin:0 0 16px;">über das Portal ist eine neue Seminaranfrage der Schule <strong>{{ $seminar->partner->name }}</strong> eingegangen: {{ $seminar->title }}.</p>
    @elseif ($kind === 'confirmed')
        <p style="margin:0 0 16px;">Die Schule <strong>{{ $seminar->partner->name }}</strong> hat den Termin für das Seminar <strong>{{ $seminar->title }}</strong> bestätigt. Sie können das Seminar jetzt auf „Bestätigt“ setzen.</p>
    @else
        <p style="margin:0 0 16px;">Die Schule <strong>{{ $seminar->partner->name }}</strong> hat eine Nachricht zum Seminar <strong>{{ $seminar->title }}</strong> geschickt. Sie steht im Verlauf des Seminars.</p>
    @endif
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Zum Seminar im Portal</a></td></tr></table>
@endsection
