@props(['heading' => null])

{{--
    Wissensbox (Paket "content", Corporate-Design-Vorgabe 2026-12-20): Pastellmint-Fläche für
    Hintergrundwissen und Fakten. Überschrift Dunkelmint, Fließtext Anthrazit.
--}}

<div {{ $attributes->class(['vdbs-knowledge-box']) }}>
    @if ($heading)
        <p class="vdbs-knowledge-box__heading">{{ $heading }}</p>
    @endif
    <div class="vdbs-knowledge-box__body">{{ $slot }}</div>
</div>
