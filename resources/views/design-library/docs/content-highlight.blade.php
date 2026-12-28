<p>Paket <strong>Inhalte</strong> · <code>&lt;x-vdbs.content.highlight&gt;</code> ·
<a href="{{ route('design-library.show', 'content-highlight') }}">Zur Beispielseite</a></p>

<h2>Wofür</h2>
<p>Grafisches Markenelement (Corporate Design 2026) für kurze, plakative Botschaften: eine leicht geneigte
Mint- oder Lila-Fläche hinter dem Text, in NeulandFont.</p>

<h2>Wann verwenden</h2>
<ul>
    <li>Für ein einzelnes, kurzes Wort oder einen kurzen Ausdruck, der als Markenelement hervorstechen soll
        (Hero-Titel, hervorgehobenes Schlagwort im Fließtext).</li>
    <li><code>variant="lila"</code> auf hellem Untergrund, die Standardvariante (Mint) auch auf der lila
        Kopfzeile.</li>
</ul>

<h2>Wann nicht verwenden</h2>
<ul>
    <li>Für längeren Fließtext oder ganze Sätze - die Neigung und der Marker-Font (NeulandFont) sind bei
        mehr Text schwerer lesbar.</li>
    <li>Für Status/Kategorien - dafür <code>&lt;x-vdbs.data.badge&gt;</code>.</li>
</ul>

<h2>Eigenschaften</h2>
<x-vdbs.data.table caption="Eigenschaften von highlight" :columns="[
    ['key' => 'p', 'label' => 'Eigenschaft'],
    ['key' => 'v', 'label' => 'Werte'],
    ['key' => 'd', 'label' => 'Bedeutung'],
]">
    <tr><th scope="row"><code>variant</code></th><td>default (Mint-Fläche, Lila-Schrift), lila (Lila-Fläche, Mint-Schrift)</td><td>Tonfarbe der Fläche</td></tr>
</x-vdbs.data.table>

<h2>Barrierefreiheit</h2>
<p>Reiner Text im Slot bleibt für Screenreader normaler Text - die Drehung und Fläche sind rein optisch
und ändern nichts an der Semantik. Beide Tonfarben-Kombinationen erfüllen WCAG AA.</p>
