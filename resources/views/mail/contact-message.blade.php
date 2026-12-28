@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Über das Kontaktformular des VDBS-Portals ist eine Nachricht für <strong>{{ $recipientLabel }}</strong> eingegangen.</p>
    <p style="margin:0 0 16px;"><strong>Von:</strong> {{ $senderName }} ({{ $senderEmail }})<br><strong>Betreff:</strong> {{ $topic }}</p>
    <p style="white-space: pre-line;">{{ $body }}</p>
    <p style="margin:0 0 16px;">Mit „Antworten“ erreichen Sie die absendende Person direkt.</p>
@endsection
