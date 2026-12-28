@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Veranstaltungen', 'href' => route('events.public.index')], ['label' => 'Anmeldung bestätigt']];
@endphp

<x-layouts.app title="Anmeldung bestätigt" width="narrow">
    @if ($registration)
        <x-vdbs.layout.page-header title="Deine Anmeldung ist bestätigt" :lead="'Danke, '.$registration->name.'! Du bist für '.$registration->event->title.' angemeldet.'" :breadcrumb="$crumbs" />

        <p>Dein Ticketcode:</p>
        <x-vdbs.data.code-list :codes="[$registration->ticket()]" label="Ticketcode" />

        <p>Wir haben dir die Anmeldebestätigung auch per E-Mail geschickt. Halte den Ticketcode am Veranstaltungstag bereit.</p>
        <p><x-vdbs.actions.button variant="secondary" :href="route('events.public.index')">Zu den Veranstaltungen</x-vdbs.actions.button></p>
    @else
        <x-vdbs.layout.page-header title="Der Link ist nicht mehr gültig" :breadcrumb="$crumbs" />
        <p>Die Anmeldung ist abgelaufen oder die Veranstaltung ist inzwischen ausgebucht. Bitte melde dich bei Bedarf noch einmal an.</p>
        <p><x-vdbs.actions.button :href="route('events.public.index')">Zu den Veranstaltungen</x-vdbs.actions.button></p>
    @endif
</x-layouts.app>
