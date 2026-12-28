@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">der Stichtag ({{ $seminar->application_deadline->format('d.m.Y') }}) für das Seminar <strong>{{ $seminar->title }}</strong> ist vorbei.
        @if ($interested > 0) Es haben {{ $interested }} Teamende Interesse bekundet. Sie können die Interessenbekundungen jetzt sichten und das Team zusammenstellen (gesucht: {{ $seminar->team_needed }}).
        @else Es hat niemand Interesse bekundet. Sie können den Stichtag verschieben oder das Team direkt ansprechen.
        @endif
    </p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;"><tr><td style="background:#087749;padding:12px 22px;"><a href="{{ $url }}" style="font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">Zum Seminar im Portal</a></td></tr></table>
@endsection
