@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Veranstaltungen', 'href' => route('events.public.index')], ['label' => 'Abmelden']];
@endphp

<x-layouts.app title="Abmelden" width="narrow">
    <x-vdbs.layout.page-header title="Von der Veranstaltung abmelden?" :lead="$registration->name.', du bist für '.$registration->event->title.' '.($registration->isWaitlisted() ? 'auf der Warteliste' : 'angemeldet').'.'" :breadcrumb="$crumbs" />

    <p>Wenn du dich abmeldest, werden deine Angaben gelöscht und dein Platz wird frei. Das lässt sich nicht rückgängig machen.</p>

    <x-vdbs.forms.form :action="$action">
        <x-slot:actions>
            <x-vdbs.actions.button type="submit" variant="danger" icon="trash-2">Ja, abmelden</x-vdbs.actions.button>
            <x-vdbs.actions.button variant="text" :href="route('events.public.index')">Nein, ich bleibe angemeldet</x-vdbs.actions.button>
        </x-slot:actions>
    </x-vdbs.forms.form>
</x-layouts.app>
