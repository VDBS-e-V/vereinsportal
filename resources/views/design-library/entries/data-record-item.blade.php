<p>Paket <strong>Daten</strong> · <code>&lt;x-vdbs.data.record-item&gt;</code></p>

<p>Einzelne Zeile einer <code>&lt;x-vdbs.data.record-list&gt;</code> - gehört immer in eine solche Liste,
siehe <a href="{{ route('design-library.show', 'data-record-list') }}">Record List</a> für das
vollständige Beispiel.</p>

<ul class="vdbs-library-demo" style="list-style:none;margin:0;padding:0">
    <x-vdbs.data.record-item title="Einzelne Zeile außerhalb einer Liste (nur zur Ansicht)" href="#" description="Normalerweise steht diese Zeile innerhalb einer Record List." :meta="['Beispiel-Meta']" />
</ul>
