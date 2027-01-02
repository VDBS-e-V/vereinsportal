@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Vorstand'], ['label' => 'Mitgliedschaften', 'href' => route('membership.index')], ['label' => 'Import']];
    $importErrors = session('import_errors', []);
    $statusLabels = ['new' => 'Neu', 'error' => 'Fehler'];
    $statusTones = ['new' => 'success', 'error' => 'error'];
@endphp

<x-layouts.app title="Mitgliedschaften importieren" width="medium">
    <x-vdbs.layout.page-header title="Mitgliedschaften importieren" lead="Bestehende Mitgliedschaften aus einer Liste übernehmen. Zuerst sieh eine Vorschau, erst danach wird gespeichert." :breadcrumb="$crumbs" />

    @if ($importErrors !== [])
        <x-vdbs.feedback.alert variant="error" title="Die Liste wurde nicht importiert ({{ session('import_error_count') }} Fehler)">
            Bitte korrigieren Sie die Liste und prüfen Sie sie erneut. Es wurde nichts gespeichert.
            <ul>@foreach ($importErrors as $error)<li>{{ $error }}</li>@endforeach</ul>
        </x-vdbs.feedback.alert>
    @endif

    @if ($preview === null)
        <x-vdbs.content.prose>
            <h2>So geht es</h2>
            <ol>
                <li>Lade die <a href="{{ route('membership.import.template') }}">Vorlage</a> herunter und trag die Mitgliedschaften ein, oder fügen Sie die Liste unten direkt ein.</li>
                <li>Prüfen Sie die Vorschau. Nichts wird gespeichert, bis Sie bestätigen.</li>
                <li>Danach können Sie je Mitgliedschaft Dokumente hochladen (Antrag, Altbestand).</li>
            </ol>
            <p>Erlaubte Spalten: <strong>Vorname</strong> und <strong>Nachname</strong> (Pflicht), Geburtsdatum, E-Mail, Beitritt, Austritt, Notiz. Datumsangaben als TT.MM.JJJJ. Ohne Beitritt wird ein Antrag erfasst, mit Beitritt eine aufgenommene Mitgliedschaft; ein Austritt braucht einen Beitritt. Höchstens {{ \App\Modules\Membership\Services\MembershipImporter::MAX_ROWS }} Einträge, Datei bis 2 MB. Eine Person, die schon eine beantragte oder laufende Mitgliedschaft hat, wird als Fehler gemeldet.</p>
        </x-vdbs.content.prose>

        <x-vdbs.forms.form :action="route('membership.import.preview')" :files="true" style="margin-top:var(--space-6)">
            <x-vdbs.forms.file name="file" label="CSV- oder Textdatei" accept=".csv,.txt,text/csv,text/plain" :optional="true" />
            <x-vdbs.forms.textarea name="list" label="Oder Liste einfügen" :optional="true" :rows="8" hint="Kopfzeile wie in der Vorlage, dann eine Mitgliedschaft je Zeile" />
            <x-slot:actions>
                <x-vdbs.actions.button type="submit" icon="eye">Vorschau anzeigen</x-vdbs.actions.button>
                <x-vdbs.actions.button variant="text" :href="route('membership.index')">Abbrechen</x-vdbs.actions.button>
            </x-slot:actions>
        </x-vdbs.forms.form>
    @else
        @php($counts = $preview['counts'])
        <x-vdbs.layout.grid :columns="4" style="margin-bottom:var(--space-6)">
            <x-vdbs.data.stat label="Einträge in der Liste" value="{{ $counts['total'] }}" icon="users" />
            <x-vdbs.data.stat label="Aufnahmen" value="{{ $counts['admitted'] }}" icon="plus" tone="success" />
            <x-vdbs.data.stat label="Anträge" value="{{ $counts['requested'] }}" icon="mail" />
            <x-vdbs.data.stat label="Fehler" value="{{ $counts['errors'] }}" icon="triangle-alert" :tone="$counts['errors'] > 0 ? 'error' : 'neutral'" />
        </x-vdbs.layout.grid>

        @if ($preview['errors'] !== [])
            <x-vdbs.feedback.alert variant="error" title="Die Liste hat Fehler">
                Es wird nichts importiert, solange Fehler in der Liste stehen. Bitte korrigieren Sie sie und prüfen Sie erneut.
                <ul>@foreach (array_slice($preview['errors'], 0, 50) as $error)<li>{{ $error }}</li>@endforeach</ul>
            </x-vdbs.feedback.alert>
            <p style="margin-top:var(--space-4)"><x-vdbs.actions.button :href="route('membership.import')" icon="arrow-left">Zurück</x-vdbs.actions.button></p>
        @else
            <x-vdbs.data.table caption="Vorschau der ersten Einträge" :columns="[['key' => 'line', 'label' => 'Zeile'], ['key' => 'name', 'label' => 'Name'], ['key' => 'starts', 'label' => 'Beitritt'], ['key' => 'ends', 'label' => 'Austritt'], ['key' => 'status', 'label' => 'Ergebnis']]">
                @foreach (array_slice($preview['rows'], 0, 100) as $row)
                    <tr>
                        <td>{{ $row['line'] }}</td>
                        <td>{{ $row['name'] }}</td>
                        <td>{{ $row['starts'] ?? '' }}</td>
                        <td>{{ $row['ends'] ?? '' }}</td>
                        <td><x-vdbs.data.badge :tone="$statusTones[$row['status']]">{{ $statusLabels[$row['status']] }}</x-vdbs.data.badge> {{ $row['message'] }}</td>
                    </tr>
                @endforeach
            </x-vdbs.data.table>
            @if (count($preview['rows']) > 100)
                <p>Gezeigt werden die ersten 100 von {{ count($preview['rows']) }} Zeilen.</p>
            @endif

            <x-vdbs.forms.form :action="route('membership.import.store')" style="margin-top:var(--space-6)">
                <input type="hidden" name="list" value="{{ $list }}">
                <x-slot:actions>
                    <x-vdbs.actions.button type="submit" icon="check">{{ $counts['new'] }} Mitgliedschaften importieren</x-vdbs.actions.button>
                    <x-vdbs.actions.button variant="text" :href="route('membership.import')">Abbrechen</x-vdbs.actions.button>
                </x-slot:actions>
            </x-vdbs.forms.form>
        @endif
    @endif
</x-layouts.app>
