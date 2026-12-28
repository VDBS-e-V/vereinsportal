<p>Paket <strong>Rückmeldung</strong> · <code>&lt;x-vdbs.feedback.danger-zone&gt;</code> ·
<a href="{{ route('design-library.show', 'feedback-danger-zone') }}">Zur Beispielseite</a></p>

<h2>Wofür</h2>
<p>Umrandete Fläche, die eine folgenreiche Kontoeinstellung (z. B. "Konto löschen") sichtbar von den
übrigen, harmlosen Einstellungen abhebt.</p>

<h2>Wann verwenden</h2>
<ul>
    <li>Genau einmal pro Einstellungsseite, am Ende, für die eine wirklich folgenreiche Aktion.</li>
    <li>Immer in Kombination mit <code>&lt;x-vdbs.overlays.confirm-dialog&gt;</code>: die Gefahrenzone
        rahmt die Einstellung ein, der Dialog holt die eigentliche Bestätigung ein (siehe
        <code>resources/views/account/deletion.blade.php</code>).</li>
</ul>

<h2>Wann nicht verwenden</h2>
<ul>
    <li>Für eine einzelne gefährliche Aktion in einer Tabellenzeile oder Werkzeugleiste - dafür reicht
        <code>&lt;x-vdbs.actions.button variant="danger"&gt;</code> mit dem Bestätigungsdialog, ohne
        eigene umrahmte Fläche.</li>
    <li>Für normale Hinweise/Fehlermeldungen - dafür <code>&lt;x-vdbs.feedback.alert variant="error"&gt;</code>.</li>
</ul>

<h2>Eigenschaften</h2>
<x-vdbs.data.table caption="Eigenschaften von danger-zone" :columns="[
    ['key' => 'p', 'label' => 'Eigenschaft'],
    ['key' => 'v', 'label' => 'Werte'],
    ['key' => 'd', 'label' => 'Bedeutung'],
]">
    <tr><th scope="row"><code>title</code></th><td>Text</td><td>Überschrift der Gefahrenzone</td></tr>
    <tr><th scope="row"><code>description</code></th><td>Text (optional)</td><td>Erklärung der Folgen</td></tr>
</x-vdbs.data.table>

<h2>Barrierefreiheit</h2>
<p>Die Abgrenzung erfolgt über Rahmen, Fläche <em>und</em> Text (Titel in Fehlerfarbe), nicht allein über
Farbe. Die auslösende Aktion bleibt ein normaler <code>&lt;x-vdbs.actions.button&gt;</code> mit allen
dessen Tastatur-/Screenreader-Eigenschaften.</p>
