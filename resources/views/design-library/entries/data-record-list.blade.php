<p>Paket <strong>Daten</strong> · <code>&lt;x-vdbs.data.record-list&gt;</code> mit <code>&lt;x-vdbs.data.record-item&gt;</code></p>

<p>Zeilenliste für gleichartige Datensätze mit Titel, optionaler Beschreibung, Meta-Angaben und
rechtsbündigen Aktionen - z. B. Dokumente, Anträge oder Protokolleinträge.</p>

<h2>Standard</h2>
<div class="vdbs-library-demo">
    <x-vdbs.data.record-list label="Beispiel-Datensätze">
        <x-vdbs.data.record-item title="Protokoll Vorstandssitzung 2026-11-04" href="#" description="Beschlüsse zur Satzungsänderung und zum Jahresbudget." :meta="['Erstellt am 04.11.2026', 'Von Erika Musterfrau']">
            <x-vdbs.actions.button variant="text" icon="download">Herunterladen</x-vdbs.actions.button>
        </x-vdbs.data.record-item>
        <x-vdbs.data.record-item title="Protokoll Vorstandssitzung 2026-09-02" href="#" :meta="['Erstellt am 02.09.2026']">
            <x-vdbs.actions.button variant="text" icon="download">Herunterladen</x-vdbs.actions.button>
        </x-vdbs.data.record-item>
    </x-vdbs.data.record-list>
</div>
