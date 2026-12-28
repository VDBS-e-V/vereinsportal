@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag,</p>
    <p style="margin:0 0 16px;">{{ $text }}</p>
    <p style="margin:0 0 16px;"><strong>{{ $typeLabel }} {{ $number }}</strong></p>
    <p style="margin:0 0 16px;">Details sehen Sie nach der Anmeldung im Portal unter „Anträge“.</p>
@endsection
