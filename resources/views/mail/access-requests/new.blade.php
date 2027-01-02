@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">im VDBS-Portal wartet ein neuer Antrag auf Zugang auf deine Prüfung: <a href="{{ $url }}" style="color:#087749;text-decoration:underline;">Antrag ansehen</a></p>
    <p style="margin:0 0 16px;">Diese Nachricht enthält aus Datenschutzgründen keine Angaben zur Person.</p>
@endsection
