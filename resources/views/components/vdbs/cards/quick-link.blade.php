@props(['label', 'href', 'tone' => null, 'icon' => null, 'primary' => false])

{{-- Eine Kachel in <x-vdbs.cards.quick-links>. tone 1–6 = Gruppenfarbe als Akzent (Text bleibt Ink). primary = empfohlene nächste Handlung (dunkle Aktionsfläche). --}}

@php
    $tone = $tone !== null ? max(1, min(6, (int) $tone)) : null;
@endphp

<li {{ $attributes->class(['vdbs-quick-link', "vdbs-quick-link--tone-{$tone}" => $tone !== null, 'vdbs-quick-link--primary' => $primary]) }}>
    <a class="vdbs-quick-link__link" href="{{ $href }}">
        @if ($icon)
            <span class="vdbs-quick-link__icon-wrap"><x-vdbs.icon class="vdbs-quick-link__icon" :name="$icon" :size="24" /></span>
        @endif
        <span class="vdbs-quick-link__label">{{ $label }}</span>
    </a>
</li>
