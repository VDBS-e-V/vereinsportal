@props(['label'])

{{--
    Record List (Paket "Daten"): Liste von Zeilen (<x-vdbs.data.record-item>) mit Trennlinien.
    label  Beschriftung der Liste für Screenreader (Pflicht)
    Slot: <x-vdbs.data.record-item>
--}}

<ul {{ $attributes->class('vdbs-record-list') }} aria-label="{{ $label }}">
    {{ $slot }}
</ul>
