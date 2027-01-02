@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
<p style="margin:0 0 16px;">zu der Schule <strong>{{ $partner->name }}</strong> ({{ $senderName }}) gibt es eine Nachricht für deine Koordination:</p>
<div style="margin:0 0 16px;padding:12px 16px;border-left:3px solid #087749;">{!! rich_text($body) !!}</div>
<p style="margin:0 0 16px;">Antworten Sie direkt auf diese Mail, dann erreichen Sie {{ $senderName }}.</p>
@endsection
