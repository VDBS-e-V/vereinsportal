@props(['heading' => null, 'prompt' => false])

{{--
    Reflexions-/Diskussionsbox (Paket "content", Corporate-Design-Vorgabe 2026-12-20): Pastelllila-Fläche
    für Reflexions- und Diskussionsfragen. Überschrift Markenlila, Fließtext Anthrazit.
    prompt  true  = kurze Impulsfrage: Überschrift in NeulandFont statt Lato (Styleguide Kap. 5, nur für
                    kurze, plakative Botschaften - nicht für lange Fragen oder Fließtext verwenden).
--}}

<div {{ $attributes->class(['vdbs-reflection-box']) }}>
    @if ($heading)
        <p @class(['vdbs-reflection-box__heading', 'vdbs-reflection-box__heading--prompt' => $prompt])>{{ $heading }}</p>
    @endif
    <div class="vdbs-reflection-box__body">{{ $slot }}</div>
</div>
