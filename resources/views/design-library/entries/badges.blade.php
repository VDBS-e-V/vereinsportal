<p>Paket <strong>Daten</strong> · <code>&lt;x-vdbs.data.badge&gt;</code></p>
<p>Kleine Markierung für Status oder Kategorie. Neutral, Erfolg, Warnung und Fehler sind feste Tonarten; die Kategorien 1–6 folgen den Gruppenfarben des Portals.</p>

<h2>Tonarten und Kategorien</h2>
<div class="vdbs-library-demo" style="display:flex;flex-wrap:wrap;gap:var(--space-2)">
    <x-vdbs.data.badge>Neutral</x-vdbs.data.badge>
    <x-vdbs.data.badge tone="success">Erfolg</x-vdbs.data.badge>
    <x-vdbs.data.badge tone="warning">Warnung</x-vdbs.data.badge>
    <x-vdbs.data.badge tone="error">Fehler</x-vdbs.data.badge>
    @foreach (range(1, 6) as $n)
        <x-vdbs.data.badge :category="$n">Kategorie {{ $n }}</x-vdbs.data.badge>
    @endforeach
</div>

<h2>Eigenschaften</h2>
<x-vdbs.data.table caption="Eigenschaften von badge" :columns="[
    ['key' => 'p', 'label' => 'Eigenschaft'],
    ['key' => 'v', 'label' => 'Werte'],
    ['key' => 'd', 'label' => 'Bedeutung'],
]">
    <tr><th scope="row"><code>tone</code></th><td>neutral (Standard), success, warning, error</td><td>feste Statusfarbe</td></tr>
    <tr><th scope="row"><code>category</code></th><td>1–6</td><td>Gruppenfarbe statt Tonart, z. B. für Bereiche/Kategorien</td></tr>
</x-vdbs.data.table>
