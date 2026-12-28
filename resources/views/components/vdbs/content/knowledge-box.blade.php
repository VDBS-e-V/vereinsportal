@props(['variant' => 'default', 'heading' => null])

{{--
    Knowledge Box (Paket "Inhalte", Corporate Design 2026): Pastellmint-Fläche für
    Hintergrundwissen und Fakten.
    heading  optionale Überschrift (sonst nur Fließtext im Slot)
    Slot: der Wissenstext
--}}

@php
    $variants = ['default'];
    $variant = in_array($variant, $variants, true) ? $variant : 'default';
@endphp

<div {{ $attributes->class(['vdbs-knowledge-box', "vdbs-knowledge-box--{$variant}"]) }}>
    @if ($heading)
        <p class="vdbs-knowledge-box__heading">{{ $heading }}</p>
    @endif

    <div class="vdbs-knowledge-box__body">
        {{ $slot }}
    </div>
</div>
