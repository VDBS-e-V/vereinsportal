@props(['variant' => 'default', 'heading' => null, 'prompt' => false])

{{--
    Reflection Box (Paket "Inhalte", Corporate Design 2026): Pastelllila-Fläche für
    Reflexions- und Diskussionsfragen.
    heading  optionale Überschrift
    prompt   true für kurze, plakative Impulsfragen (NeulandFont); nicht für Fließtext oder lange Fragen
    Slot: der Reflexionstext
--}}

@php
    $variants = ['default'];
    $variant = in_array($variant, $variants, true) ? $variant : 'default';
    $headingClass = 'vdbs-reflection-box__heading' . ($prompt ? ' vdbs-reflection-box__heading--prompt' : '');
@endphp

<div {{ $attributes->class(['vdbs-reflection-box', "vdbs-reflection-box--{$variant}"]) }}>
    @if ($heading)
        <p class="{{ $headingClass }}">{{ $heading }}</p>
    @endif

    <div class="vdbs-reflection-box__body">
        {{ $slot }}
    </div>
</div>
