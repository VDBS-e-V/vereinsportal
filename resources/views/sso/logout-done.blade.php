<x-layouts.app title="Abmeldung" width="narrow">
    <x-vdbs.layout.page-header title="Abmeldung" lead="Die ausgewählten Portal-Zugriffstokens wurden widerrufen." />
    <p>Der Browser benachrichtigt die folgenden Dienste. Ob deren eigene Sitzung endet, hängt vom jeweiligen Dienst ab.</p>
    <ul>
        @foreach ($services as $service)
            <li>{{ $service['name'] }} – <a href="{{ $service['url'] }}" target="_blank" rel="noopener noreferrer">Abmeldung direkt öffnen</a></li>
        @endforeach
    </ul>
    @foreach ($services as $service)
        <iframe src="{{ $service['url'] }}" title="Abmeldung bei {{ $service['name'] }}" width="1" height="1" referrerpolicy="no-referrer" sandbox="allow-scripts allow-same-origin" hidden></iframe>
    @endforeach
    <x-vdbs.actions.button :href="$next">Weiter</x-vdbs.actions.button>
</x-layouts.app>
