@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">{{ $greetingName !== '' ? 'Guten Tag '.$greetingName.',' : 'Guten Tag,' }}</p>
    <p style="margin:0 0 16px;">mit Ihrem persönlichen Zugang sehen Sie die Seminare, für die der Verband für Demokratiebildung und Bibliotheken an Schulen e. V. ein Team sucht, und bewerben sich ohne eigenes Konto.</p>
    <p style="margin:0 0 16px;"><strong>So melden Sie sich an:</strong></p>
    <p style="margin:0 0 16px;">Klicken Sie auf diesen Link:<br><a href="{{ $accessLink }}" style="color:#087749;text-decoration:underline;">{{ $accessLink }}</a></p>
    <p style="margin:0 0 16px;">Oder öffnen Sie <a href="{{ route('access.code') }}" style="color:#087749;text-decoration:underline;">{{ route('access.code') }}</a> und geben Sie dort Ihre E-Mail-Adresse und diesen Code ein:<br><strong style="font-size:20px;letter-spacing:2px">{{ $accessCode }}</strong></p>
    <p style="color:#475569;font-size:14px">Der Zugang gehört nur Ihnen. Bitte geben Sie Link und Code nicht weiter. Bei Fragen am Telefon nennen wir Ihnen nur die letzten zwei Zeichen des Codes zur Kontrolle: …{{ $codeHint }}</p>
    <hr style="border:0;border-top:1px solid #cbd5e1">
    <p style="font-size:13px;color:#475569">Sie erhalten diese Nachricht, weil Ihre Adresse auf der Mailingliste des Verbands für Demokratiebildung und Bibliotheken an Schulen e. V. steht. <a href="{{ $unsubscribeUrl }}" style="color:#087749;text-decoration:underline;">Mitteilungen dieser Art abbestellen</a></p>
@endsection
