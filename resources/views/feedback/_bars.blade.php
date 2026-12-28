{{-- Balkendiagramm für Verteilungen: $rows = [Bezeichnung => Anzahl]. Die Zahl steht am Balken, damit nichts nur über Farbe läuft. --}}
@php
    $max = max(1, max(array_values($rows) ?: [0]));
    $total = array_sum($rows);
@endphp
<div style="display:grid;gap:var(--space-2);margin-top:var(--space-2)">
    @foreach ($rows as $label => $count)
        <div style="display:grid;grid-template-columns:minmax(7rem,14rem) minmax(0,1fr) 4.5rem;gap:var(--space-3);align-items:center">
            <span style="font-size:var(--font-size-small);overflow-wrap:anywhere">{{ $label }}</span>
            <span style="display:block;height:0.875rem;background:var(--color-grau-linie)" aria-hidden="true">
                <span style="display:block;height:100%;width:{{ round($count / $max * 100) }}%;background:var(--bg-action)"></span>
            </span>
            <span style="font-size:var(--font-size-small);text-align:right;font-variant-numeric:tabular-nums">{{ $count }}@if ($total > 0) <span style="color:var(--text-muted)">({{ round($count / $total * 100) }} %)</span>@endif</span>
        </div>
    @endforeach
</div>
