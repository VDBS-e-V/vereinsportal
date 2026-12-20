@props(['tone' => 'mint'])

{{--
    Markierungsfläche (Paket "content", Corporate-Design-Vorgabe 2026-12-20): grafisches Markenelement,
    erinnert an farbige Markierungen auf Moderationsmaterial. Nur für kurze, wichtige Botschaften, nicht
    für allgemeine Überschriften.
    tone  mint (Standard) = Mint-Fläche, Lila-Schrift | lila = Lila-Fläche, Mint-Schrift
--}}

@php $tone = $tone === 'lila' ? 'lila' : 'mint'; @endphp

<span {{ $attributes->class(['vdbs-highlight', 'vdbs-highlight--lila' => $tone === 'lila']) }}>{{ $slot }}</span>
