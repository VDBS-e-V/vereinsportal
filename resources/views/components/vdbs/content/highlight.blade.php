@props(['variant' => 'default'])

{{--
    Highlight (Paket "Inhalte"): grafisches Markenelement für kurze, plakative Botschaften
    (Corporate Design 2026) — leicht geneigte Mint- oder Lila-Fläche, kein Fließtext.
    variant  default (Mint-Fläche, Lila-Schrift) | lila (Lila-Fläche, Mint-Schrift)
    Slot: der kurze Text (ein paar Worte)
--}}

@php
    $variants = ['default', 'lila'];
    $variant = in_array($variant, $variants, true) ? $variant : 'default';
@endphp

<span {{ $attributes->class(['vdbs-highlight', "vdbs-highlight--{$variant}"]) }}>
    {{ $slot }}
</span>
