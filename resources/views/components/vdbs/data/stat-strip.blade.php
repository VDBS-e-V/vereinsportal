@props(['label' => 'Kennzahlen'])

{{--
    Zahlenleiste (Paket "data"): Kennzahlen ohne Kästen, durch feine Linien getrennt. Die Farbe steht nur als dünner Strich links an jeder Zahl.
    Inhalt: <x-vdbs.data.stat-item> je Kennzahl.
--}}

<div {{ $attributes->class(['vdbs-stat-strip']) }} role="group" aria-label="{{ $label }}">
    {{ $slot }}
</div>
