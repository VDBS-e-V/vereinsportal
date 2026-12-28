<p>Paket <strong>Karten</strong> · <code>&lt;x-vdbs.cards.card&gt;</code> ·
<a href="{{ route('design-library.show', 'karten') }}">Zur Beispielseite</a></p>

<h2>Wofür</h2>
<p>Die Standard-Karte in vier Varianten: standard (neutrale Fläche), info (Mint-Hinweisfläche), statement
(Lila-/Markenfläche) und quote (Zitat als <code>&lt;blockquote&gt;</code>).</p>

<h2>Wann verwenden</h2>
<ul>
    <li>Für in sich geschlossene Inhaltsblöcke mit optionalem Titel, Quelle und Aktionen.</li>
    <li><code>variant="quote"</code> für Zitate mit Quellenangabe.</li>
</ul>

<h2>Wann nicht verwenden</h2>
<ul>
    <li>Für eine reine Hintergrundfläche ohne eigene Bedeutung (z. B. eine Vorschau) - dafür
        <code>&lt;x-vdbs.layout.panel&gt;</code>.</li>
    <li>Für Status-/Fehlermeldungen - dafür <code>&lt;x-vdbs.feedback.alert&gt;</code>.</li>
    <li>Für anklickbare Vorschau-Kacheln mit Bild - dafür <code>&lt;x-vdbs.cards.teaser&gt;</code>.</li>
</ul>

<h2>Eigenschaften</h2>
<x-vdbs.data.table caption="Eigenschaften von card" :columns="[
    ['key' => 'p', 'label' => 'Eigenschaft'],
    ['key' => 'v', 'label' => 'Werte'],
    ['key' => 'd', 'label' => 'Bedeutung'],
]">
    <tr><th scope="row"><code>variant</code></th><td>standard (Standard), info, statement, quote</td><td>Fläche/Form der Karte</td></tr>
    <tr><th scope="row"><code>title</code></th><td>Text (optional)</td><td>Kartentitel</td></tr>
    <tr><th scope="row"><code>source</code></th><td>Text (optional)</td><td>Quellenangabe, z. B. bei <code>quote</code></td></tr>
    <tr><th scope="row">Slot <code>actions</code></th><td>Buttons (optional)</td><td>Aktionen am Kartenende</td></tr>
</x-vdbs.data.table>

<h2>Barrierefreiheit</h2>
<p>Der Titel ist eine echte Überschrift (<code>&lt;h3&gt;</code>) - bei mehreren Karten auf einer Seite
achten, dass die Überschriftenebenen davor und danach dazu passen. <code>quote</code> nutzt das
semantisch passende <code>&lt;blockquote&gt;</code>.</p>
