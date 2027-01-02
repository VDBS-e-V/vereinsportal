@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">zu dieser E-Mail-Adresse wurde ein Antrag auf Zugang zum VDBS-Portal gestellt. Dazu gibt es bei uns bereits einen Eintrag. Wenn du schon ein Konto haben, können dich hier anmelden: <a href="{{ $loginUrl }}" style="color:#087749;text-decoration:underline;">{{ $loginUrl }}</a>. dein Passwort vergessen? <a href="{{ $resetUrl }}" style="color:#087749;text-decoration:underline;">Passwort zurücksetzen</a>.</p>
    <p style="margin:0 0 16px;">Wenn du den Antrag nicht gestellt haben, können Sie diese Nachricht ignorieren. Bei Fragen: <a href="{{ $contactUrl }}" style="color:#087749;text-decoration:underline;">{{ $contactUrl }}</a></p>
@endsection
