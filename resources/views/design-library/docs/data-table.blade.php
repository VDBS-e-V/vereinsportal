<p>Paket <strong>Daten</strong> · <code>&lt;x-vdbs.data.table&gt;</code> ·
<a href="{{ route('design-library.show', 'tabellen') }}">Zur Beispielseite</a></p>

<h2>Wofür</h2>
<p>Tabelle mit Zebra-Streifen, sortierbaren Spalten und optionaler Zeilenauswahl - für Daten, bei denen
Spalten tatsächlich vergleichbare Werte über mehrere Zeilen hinweg sind.</p>

<h2>Wann verwenden</h2>
<ul>
    <li>Für Verwaltungslisten mit mehreren vergleichbaren Spalten (z. B. Name, Status, Datum).</li>
    <li>Mit <code>sortable</code>/<code>href</code> je Spalte für serverseitige Sortierung ohne JavaScript.</li>
    <li>Mit <code>selectAll</code> auf einer Spalte für Massenaktionen über Formular-<code>checkbox</code>en.</li>
</ul>

<h2>Wann nicht verwenden</h2>
<ul>
    <li>Für gleichartige Datensätze, bei denen jede Zeile eher eine Karte/ein Datensatz als eine
        Tabellenzeile ist - dafür <code>&lt;x-vdbs.data.record-list&gt;</code>.</li>
    <li>Für wenige, unstrukturierte Beschriftung/Wert-Paare - dafür <code>&lt;x-vdbs.data.detail-list&gt;</code>.</li>
</ul>

<h2>Eigenschaften</h2>
<x-vdbs.data.table caption="Eigenschaften von table" :columns="[
    ['key' => 'p', 'label' => 'Eigenschaft'],
    ['key' => 'v', 'label' => 'Werte'],
    ['key' => 'd', 'label' => 'Bedeutung'],
]">
    <tr><th scope="row"><code>caption</code></th><td>Text</td><td>Beschriftung der Tabelle für Screenreader (Pflicht)</td></tr>
    <tr><th scope="row"><code>columns</code></th><td>Liste aus <code>['key','label','sortable','href','selectAll']</code></td><td>Spaltenkopf, Sortierung, Massenauswahl</td></tr>
    <tr><th scope="row"><code>zebra</code></th><td>true (Standard) / false</td><td>abwechselnd eingefärbte Zeilen</td></tr>
    <tr><th scope="row"><code>sort</code>, <code>direction</code></th><td>Spalten-Key; asc/desc</td><td>aktuell sortierte Spalte und Richtung (<code>aria-sort</code>)</td></tr>
    <tr><th scope="row">Slot</th><td><code>&lt;tr&gt;</code>-Zeilen</td><td>klickbare Zeile: <code>vdbs-table__row--link</code> mit <code>vdbs-table__row-link</code> in einer Zelle</td></tr>
</x-vdbs.data.table>

<h2>Barrierefreiheit</h2>
<p>Die <code>caption</code> ist Pflicht und für Screenreader immer vorhanden (auch wenn sie keinen
Titel über der Tabelle will). Sortierbare Spalten sind Links (funktionieren ohne JavaScript) und tragen
<code>aria-sort</code>. Die Tabelle steht in einer waagerecht scrollbaren Region
(<code>role="region"</code>, <code>tabindex="0"</code>) für schmale Bildschirme.</p>
