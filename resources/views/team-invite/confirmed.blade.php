<x-layouts.app title="Bewerbung bestätigt" width="narrow">
    <x-vdbs.layout.page-header title="Danke, deine Bewerbung zählt" lead="{{ $application->seminar->title }}" :breadcrumb="[['label' => 'Start', 'href' => route('home')], ['label' => 'Bewerbung']]" />

    <x-vdbs.feedback.alert variant="success" title="deine Bewerbung ist bestätigt">
        Die Koordination sichtet die Bewerbungen nach dem Stichtag{{ $application->seminar->application_deadline ? ' ('.$application->seminar->application_deadline->format('d.m.Y').')' : '' }} und meldet sich bei dir per E-Mail, ob du im Team sind.
    </x-vdbs.feedback.alert>

    <p>Möchten Sie deine Bewerbung zurückziehen, antworten Sie einfach auf eine Nachricht der Koordination oder schreiben Sie uns über die <a href="{{ route('portal.contact') }}">Kontaktseite</a>.</p>
</x-layouts.app>
