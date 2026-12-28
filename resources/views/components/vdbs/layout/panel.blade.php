@props(['variant' => 'default'])

{{--
    Panel (Paket "Layout"): generische Fläche mit Hintergrund und Innenabstand, z. B. für Vorschauen
    oder gruppierte Inhalte - ohne eigene Bedeutung wie Karte (<x-vdbs.cards.card>) oder Hinweis
    (<x-vdbs.feedback.alert>).
    variant  default (weitere Varianten in $variants eintragen und in panel.css gestalten)
    Slot: Standard (Inhalt)
--}}

@php
    $variants = ['default'];
    $variant = in_array($variant, $variants, true) ? $variant : 'default';
@endphp

<div {{ $attributes->class(['vdbs-panel', "vdbs-panel--{$variant}"]) }}>
    {{ $slot }}
</div>
