@props(['label', 'value', 'hint' => null, 'tone' => 'neutral'])

{{--
    Eine Kennzahl der Zahlenleiste (siehe stat-strip). tone: neutral | success | warning | error.
--}}

@php
    $tone = in_array($tone, ['neutral', 'success', 'warning', 'error'], true) ? $tone : 'neutral';
@endphp

<div class="vdbs-stat-strip__item vdbs-stat-strip__item--{{ $tone }}">
    <p class="vdbs-stat-strip__label">{{ $label }}</p>
    <p class="vdbs-stat-strip__value">{{ $value }}</p>
    @if ($hint) <p class="vdbs-stat-strip__hint">{{ $hint }}</p> @endif
</div>
