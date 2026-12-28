<p>Paket <strong>Daten</strong> · <code>&lt;x-vdbs.data.record-list&gt;</code> ·
<a href="{{ route('design-library.show', 'data-record-list') }}">Zur Beispielseite</a></p>

<h2>Wofür</h2>
<p>Zeilenliste für gleichartige Datensätze mit Titel, optionaler Beschreibung, Meta-Angaben und
rechtsbündigen Aktionen - z. B. Dokumente, Protokolle oder Anträge.</p>

<h2>Wann verwenden</h2>
<ul>
    <li>Für Listen, bei denen jede Zeile zu einem eigenen Datensatz führt (Titel ist ein Link) und
        optional eine oder mehrere Aktionen daneben stehen.</li>
</ul>

<h2>Wann nicht verwenden</h2>
<ul>
    <li>Für eine einfache Linkliste ohne Meta/Aktionen - dafür <code>&lt;x-vdbs.data.related-links&gt;</code>
        (schlichter, mit Pfeil statt Aktionen).</li>
    <li>Für tabellarische Daten mit mehreren vergleichbaren Spalten - dafür <code>&lt;x-vdbs.data.table&gt;</code>.</li>
    <li>Für Termine - dafür <code>&lt;x-vdbs.data.event-list&gt;</code>/<code>event-item</code> (mit
        Datum/Uhrzeit-Spalte).</li>
</ul>

<h2>Eigenschaften</h2>
<x-vdbs.data.table caption="Eigenschaften von record-list und record-item" :columns="[
    ['key' => 'p', 'label' => 'Eigenschaft'],
    ['key' => 'v', 'label' => 'Werte'],
    ['key' => 'd', 'label' => 'Bedeutung'],
]">
    <tr><th scope="row"><code>record-list</code> <code>label</code></th><td>Text</td><td>Beschriftung der Liste für Screenreader (Pflicht)</td></tr>
    <tr><th scope="row"><code>record-item</code> <code>title</code>, <code>href</code></th><td>Text, URL</td><td>Linktext und -ziel der Zeile</td></tr>
    <tr><th scope="row"><code>record-item</code> <code>description</code></th><td>Text (optional)</td><td>Fließtext unter dem Titel</td></tr>
    <tr><th scope="row"><code>record-item</code> <code>meta</code></th><td>Liste von Texten (optional)</td><td>z. B. Datum, Autor - mit Zwischenraum getrennt</td></tr>
    <tr><th scope="row"><code>record-item</code> Slot</th><td>Buttons</td><td>rechtsbündige Aktionen</td></tr>
</x-vdbs.data.table>

<h2>Barrierefreiheit</h2>
<p>Die Liste braucht ein <code>label</code> für Screenreader. Jede Zeile hat genau einen echten Link
(den Titel); weitere Aktionen stehen als eigene, erreichbare Buttons daneben statt als zweiter Link auf
dieselbe Fläche.</p>
