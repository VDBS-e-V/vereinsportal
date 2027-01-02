{{-- Unterseite „Termine“: Termine des Seminars, Termin eintragen und entfernen. --}}
<section aria-labelledby="sessions-heading">
    <h2 id="sessions-heading" style="font-size:var(--font-size-h3)">Termine</h2>

    @if ($canManage)
        <div class="vdbs-btn-group" style="margin-bottom:var(--space-4)">
            <x-vdbs.actions.button icon="plus" data-vdbs-dialog-open="add-session">Termin hinzufügen</x-vdbs.actions.button>
        </div>
    @endif

    @if ($seminar->sessions->isEmpty())
        <p>Noch kein Termin eingetragen.</p>
    @else
        <x-vdbs.data.table caption="Termine des Seminars" :columns="[['key' => 'period', 'label' => 'Zeitraum'], ['key' => 'place', 'label' => 'Raum und Ort'], ['key' => 'notes', 'label' => 'Hinweis'], ['key' => 'action', 'label' => 'Aktion']]">
            @foreach ($seminar->sessions as $session)
                <tr>
                    <td>{{ $session->period() }}</td>
                    <td>{{ $session->placeName() ?? '–' }}</td>
                    <td>{{ $session->notes ?? '–' }}</td>
                    <td>
                        @if ($canManage)
                            <x-vdbs.actions.button variant="danger-text" size="s" data-vdbs-dialog-open="remove-session-{{ $session->id }}">Entfernen</x-vdbs.actions.button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-vdbs.data.table>
    @endif

    <p style="margin-top:var(--space-4)"><a href="{{ route('seminars.sessions.index') }}">Alle Termine aller Seminare</a></p>
</section>

@if ($canManage)
    <x-vdbs.overlays.modal id="add-session" title="Termin hinzufügen">
        <x-vdbs.forms.form :action="route('seminars.sessions.store', $seminar)" :summary="false">
            <x-vdbs.forms.form-grid :columns="3">
                <x-vdbs.forms.input name="date" label="Datum" type="date" :required="true" />
                <x-vdbs.forms.input name="start" label="Beginn" type="time" :required="true" value="09:00" />
                <x-vdbs.forms.input name="end" label="Ende" type="time" :required="true" value="15:00" />
            </x-vdbs.forms.form-grid>
            @include('seminars._room-picker')
            <x-vdbs.forms.input name="location" label="Freie Ortsangabe" :optional="true" hint="Nur, wenn kein Raum aus der Liste passt" maxlength="200" />
            <x-vdbs.forms.input name="notes" label="Hinweis" :optional="true" maxlength="500" />
            <x-slot:actions>
                <x-vdbs.actions.button type="submit" icon="plus">Termin eintragen</x-vdbs.actions.button>
                <x-vdbs.actions.button variant="text" data-vdbs-dialog-close>Abbrechen</x-vdbs.actions.button>
            </x-slot:actions>
        </x-vdbs.forms.form>
    </x-vdbs.overlays.modal>

    @foreach ($seminar->sessions as $session)
        <x-vdbs.overlays.confirm-dialog id="remove-session-{{ $session->id }}" title="Termin entfernen?" variant="danger" :action="route('seminars.sessions.destroy', [$seminar, $session])" method="delete" confirm-label="Termin entfernen">
            <p>Der Termin <strong>{{ $session->period() }}</strong> wird entfernt. Der Verlauf hält das fest.</p>
        </x-vdbs.overlays.confirm-dialog>
    @endforeach
@endif
