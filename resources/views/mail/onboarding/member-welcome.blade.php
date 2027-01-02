@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag {{ $name }},</p>
    <p style="margin:0 0 16px;">herzlich willkommen im Verband für Demokratiebildung und Bibliotheken an Schulen!@if ($startsOn) deine Mitgliedschaft beginnt am {{ $startsOn }}.@endif</p>
    @if ($documents !== [])
        <p style="margin:0 0 16px;">Im Anhang dieser E-Mail finde:</p>
        <ul>
            @foreach ($documents as $document)
                <li>{{ $document->kind->label() }}</li>
            @endforeach
        </ul>
    @endif
    @if ($portalUrl)
        <p style="margin:0 0 16px;">Mit deinem Konto im Vereinsportal können Sie deine Angaben einsehen und dein Profil pflegen: <a href="{{ $portalUrl }}" style="color:#087749;text-decoration:underline;">{{ $portalUrl }}</a></p>
    @endif
    <p style="margin:0 0 16px;">Bei Fragen melde dich gern bei uns.</p>
    <p style="margin:0 0 16px;">Mit freundlichen Grüßen<br>Der Vorstand<br>Verband für Demokratiebildung und Bibliotheken an Schulen e. V.</p>
@endsection
