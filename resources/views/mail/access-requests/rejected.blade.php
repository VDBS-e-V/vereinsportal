@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag {{ $name }},</p>
    <p style="margin:0 0 16px;">wir können deinen Antrag auf Zugang zum VDBS-Portal leider nicht annehmen.</p>
    @if ($note)
        <p style="margin:0 0 16px;">Begründung: {{ $note }}</p>
    @endif
    <p style="margin:0 0 16px;">Bei Fragen melde dich gern bei uns: <a href="{{ $contactUrl }}" style="color:#087749;text-decoration:underline;">{{ $contactUrl }}</a></p>
@endsection
