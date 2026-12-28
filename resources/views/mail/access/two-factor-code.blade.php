@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">Ihr Sicherheitscode für die Anmeldung im VDBS-Portal lautet:</p>
    <p style="font-size: 28px; font-weight: bold; letter-spacing: 6px;">{{ $code }}</p>
    <p style="margin:0 0 16px;">Der Code ist {{ $validMinutes }} Minuten gültig und kann nur einmal verwendet werden.</p>
    <p style="margin:0 0 16px;">Wenn Sie sich nicht angemeldet haben, ignorieren Sie diese Nachricht und ändern Sie bei Bedarf Ihr Passwort.</p>
@endsection
