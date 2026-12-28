<p>Paket <strong>Rückmeldung</strong> · <code>&lt;x-vdbs.feedback.danger-zone&gt;</code></p>

<p>Umrandete Fläche für folgenreiche Kontoeinstellungen, z. B. "Konto löschen" - fasst Erklärung und
auslösende Aktion sichtbar von den übrigen Einstellungen ab. Die eigentliche Rückfrage übernimmt
<code>&lt;x-vdbs.overlays.confirm-dialog&gt;</code>, nicht diese Komponente (echtes Beispiel:
<code>resources/views/account/deletion.blade.php</code>).</p>

<div class="vdbs-library-demo">
    <x-vdbs.feedback.danger-zone title="Konto löschen" description="Ihr Konto wird gesperrt und nach 30 Tagen endgültig gelöscht, wenn Sie nicht vorher abbrechen.">
        <x-vdbs.actions.button variant="danger" icon="trash-2">Konto löschen</x-vdbs.actions.button>
    </x-vdbs.feedback.danger-zone>
</div>
