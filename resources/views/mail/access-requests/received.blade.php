@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Guten Tag {{ $name }},</p>
    <p style="margin:0 0 16px;">vielen Dank, Ihr Antrag auf Zugang zum VDBS-Portal ist bei uns eingegangen (Vorgang Nr. {{ $reference }}). Die Geschäftsstelle prüft ihn und meldet sich bei Ihnen. Wenn Ihr Antrag angenommen wird, erhalten Sie eine E-Mail mit einem Link, über den Sie Ihr Passwort festlegen.</p>
@endsection
