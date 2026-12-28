@extends('mail.layouts.vdbs')

@section('content')
<p style="margin:0 0 16px;">Hallo {{ $registration->name }},</p>
    <p style="margin:0 0 16px;">die Veranstaltung <strong>{{ $event->title }}</strong> ist zurzeit ausgebucht. Deine Anmeldung ist bestätigt, du stehst aber auf der <strong>Warteliste</strong>. Wird ein Platz frei, rückst du automatisch nach und bekommst dann eine E-Mail mit deinem Ticketcode.</p>
    <p style="margin:0 0 16px;">Wenn du nicht mehr teilnehmen möchtest, kannst du dich hier abmelden (deine Daten werden dann gelöscht):<br><a href="{{ $cancelUrl }}" style="color:#087749;text-decoration:underline;">Abmelden</a></p>
@endsection
