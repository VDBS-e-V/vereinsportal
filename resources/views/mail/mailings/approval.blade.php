@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">{{ $author }} hat im Portal ein Schreiben zur Freigabe vorgelegt.</p>
    <ul>
        <li>Betreff: <strong>{{ $mailing->subject }}</strong></li>
        <li>Empfänger: {{ $mailing->recipients_count }}</li>
        @if ($mailing->send_at)
            <li>Geplanter Versand: {{ $mailing->send_at->format('d.m.Y, H:i') }} Uhr</li>
        @endif
    </ul>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Schreiben ansehen und freigeben</a></td></tr></table>
    <p style="font-size:13px;color:#475569">Sie können diese Hinweise im Portal unter Konto › Benachrichtigungen abbestellen.</p>
@endsection
