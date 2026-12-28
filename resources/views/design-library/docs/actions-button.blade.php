<p>Paket <strong>Aktionen</strong> · <code>&lt;x-vdbs.actions.button&gt;</code> ·
<a href="{{ route('design-library.show', 'buttons') }}">Zur Beispielseite</a></p>

<h2>Wofür</h2>
<p>Der einzige Button-Baustein für Buttons und Links im Button-Stil - Wichtigkeit (<code>variant</code>),
Tonfarbe (<code>tone</code>), Größe und Fläche sind unabhängig kombinierbar.</p>

<h2>Wann verwenden</h2>
<ul>
    <li>Für jede klickbare Aktion, die wie ein Button aussehen soll - ob <code>&lt;button&gt;</code> oder
        <code>&lt;a&gt;</code> (gesteuert über <code>href</code>) entscheidet die Komponente selbst.</li>
    <li>Höchstens ein <code>primary</code>-Button pro Bereich/Formular - sonst ist nicht klar, welche
        Aktion die wichtigste ist.</li>
    <li>Für reine Icon-Buttons (<code>label</code> ohne Slot-Inhalt) - z. B. in Tabellenzeilen.</li>
</ul>

<h2>Wann nicht verwenden</h2>
<ul>
    <li>Für reine Navigationslinks im Fließtext - dafür ein normaler <code>&lt;a&gt;</code> mit
        <code>variant="text"</code> nur, wenn es optisch wie eine Aktion wirken soll, sonst ganz ohne
        Button-Komponente.</li>
    <li>Für Linklisten mit Pfeil - dafür <code>&lt;x-vdbs.data.related-links&gt;</code> oder
        <code>&lt;x-vdbs.data.record-list&gt;</code>.</li>
</ul>

<h2>Eigenschaften</h2>
<x-vdbs.data.table caption="Eigenschaften von button" :columns="[
    ['key' => 'p', 'label' => 'Eigenschaft'],
    ['key' => 'v', 'label' => 'Werte'],
    ['key' => 'd', 'label' => 'Bedeutung'],
]">
    <tr><th scope="row"><code>variant</code></th><td>primary (Standard), secondary, tertiary, text, activating, danger, danger-text</td><td>Wichtigkeit der Aktion</td></tr>
    <tr><th scope="row"><code>tone</code></th><td>green (Standard), lila</td><td>Tonfarbe von primary, secondary, tertiary und text</td></tr>
    <tr><th scope="row"><code>size</code></th><td>s, m (Standard), l</td><td>36, 44, 52 px Höhe</td></tr>
    <tr><th scope="row"><code>on</code></th><td>default (Standard), night, dark, brand</td><td>Fläche, auf der der Button steht</td></tr>
    <tr><th scope="row"><code>href</code></th><td>URL</td><td>gesetzt = <code>&lt;a&gt;</code>, sonst <code>&lt;button&gt;</code></td></tr>
    <tr><th scope="row"><code>icon</code>, <code>icon-position</code></th><td>Lucide-Name; start, end</td><td>Icon mit Text, mit und ohne Icon in jeder Rolle</td></tr>
    <tr><th scope="row"><code>label</code></th><td>Text</td><td>Pflicht für reine Icon-Buttons (leerer Slot): wird <code>aria-label</code> und <code>title</code></td></tr>
    <tr><th scope="row"><code>loading</code></th><td>true / false</td><td>zeigt Spinner, setzt <code>aria-busy</code> und sperrt die Aktion</td></tr>
    <tr><th scope="row"><code>disabled</code></th><td>true / false</td><td>deaktiviert (bei Links: <code>aria-disabled</code>, ohne <code>href</code>)</td></tr>
    <tr><th scope="row"><code>full</code></th><td>true / false</td><td>volle Breite</td></tr>
    <tr><th scope="row"><code>external</code></th><td>true / false</td><td>öffnet in neuem Tab (Icon und Hinweis für Screenreader)</td></tr>
    <tr><th scope="row"><code>pressed</code></th><td>true / false</td><td>für Umschalter (<code>aria-pressed</code>)</td></tr>
</x-vdbs.data.table>

<h2>Barrierefreiheit</h2>
<p>Reine Icon-Buttons brauchen <code>label</code> (wird zu <code>aria-label</code> und <code>title</code>).
Links, die in neuem Tab öffnen (<code>external</code>), bekommen automatisch einen für Screenreader
versteckten Hinweis. Deaktivierte Links bleiben über <code>aria-disabled</code> in der
Accessibility-Tree erreichbar statt ganz zu verschwinden. Alle Formen erfüllen die
Mindestgröße für Bedienelemente (<code>--size-touch</code>, 44 px) ab Größe <code>m</code>.</p>
