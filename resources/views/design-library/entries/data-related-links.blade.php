<p>Paket <strong>Daten</strong> · <code>&lt;x-vdbs.data.related-links&gt;</code></p>

<p>Einfache Linkliste mit Pfeil nach rechts, z. B. für weiterführende Materialien oder Downloads. Für
Zeilen mit Titel, Beschreibung und Aktionen stattdessen
<a href="{{ route('design-library.show', 'data-record-list') }}">Record List</a> verwenden.</p>

<div class="vdbs-library-demo">
    <x-vdbs.data.related-links
        label="Weiterführende Materialien"
        :links="[
            ['label' => 'Satzung des Vereins', 'href' => '#'],
            ['label' => 'Beitragsordnung', 'href' => '#'],
            ['label' => 'Datenschutzerklärung', 'href' => '#'],
        ]"
    />
</div>
