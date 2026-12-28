@props(['links', 'label'])

{{--
    Related Links (Paket "Daten"): einfache Linkliste mit Pfeil nach rechts, z. B. für weiterführende
    Materialien oder Downloads. Für Zeilen mit Titel, Beschreibung und Aktionen stattdessen
    <x-vdbs.data.record-list> verwenden.
    links  Liste aus ['label' => string, 'href' => string]
    label  Beschriftung der Liste für Screenreader (Pflicht)
--}}

<ul {{ $attributes->class('vdbs-related-links') }} aria-label="{{ $label }}">
    @foreach ($links as $link)
        <li><a href="{{ $link['href'] }}">{{ $link['label'] }}</a></li>
    @endforeach
</ul>
