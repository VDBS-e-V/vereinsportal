@props(['title', 'description' => null, 'variant' => 'default'])

{{--
    Danger Zone (Paket "Rückmeldung"): umrandete Fläche für folgenreiche Kontoeinstellungen, z. B. "Konto
    löschen" - fasst die Erklärung und die auslösende Aktion sichtbar von den übrigen Einstellungen ab.
    Die eigentliche Rückfrage übernimmt <x-vdbs.overlays.confirm-dialog>, nicht diese Komponente.
    title        Überschrift der Gefahrenzone
    description  Fließtext darunter
    Slot: Aktionen (Buttons)
--}}

@php
    $variants = ['default'];
    $variant = in_array($variant, $variants, true) ? $variant : 'default';
@endphp

<div {{ $attributes->class(['vdbs-danger-zone', "vdbs-danger-zone--{$variant}"]) }}>
    <div class="vdbs-danger-zone__content">
        <p class="vdbs-danger-zone__title">{{ $title }}</p>
        @if ($description)
            <p class="vdbs-danger-zone__description">{{ $description }}</p>
        @endif
    </div>

    <div class="vdbs-danger-zone__actions">
        {{ $slot }}
    </div>
</div>
