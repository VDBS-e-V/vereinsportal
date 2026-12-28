@php($crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Koordination'], ['label' => 'Feedbackformulare', 'href' => route('feedback-forms.index')], ['label' => $form->audienceLabel()]])
<x-layouts.app :title="'Fragen: '.$form->audienceLabel()" width="wide">
    <x-vdbs.layout.page-header :title="'Fragen: '.$form->audienceLabel()" :lead="'Fassung '.$form->version.'. Jede Änderung ist eine neue Fassung für Links, die ab dann angelegt werden.'" :breadcrumb="$crumbs">
        <x-slot:actions>
            <x-vdbs.actions.button variant="secondary" :href="route('feedback-forms.preview', $form)" icon="eye">Vorschau</x-vdbs.actions.button>
            <x-vdbs.actions.button variant="secondary" :href="route('feedback-forms.export', $form)" icon="download">Als Datei exportieren</x-vdbs.actions.button>
        </x-slot:actions>
    </x-vdbs.layout.page-header>

    @error('form')
        <x-vdbs.feedback.alert variant="error">{{ $message }}</x-vdbs.feedback.alert>
    @enderror

    <details style="margin-bottom:var(--space-6)">
        <summary style="cursor:pointer;font-weight:var(--font-weight-medium)">Titel und Einleitung des Formulars</summary>
        <div style="margin-top:var(--space-4)">
    <x-vdbs.forms.form :action="route('feedback-forms.update', $form)" method="put" :summary="false">
        <x-vdbs.forms.form-section title="Kopf des Formulars">
            <x-vdbs.forms.input name="title" label="Titel" :required="true" maxlength="200" :value="$form->title" />
            <x-vdbs.forms.textarea name="intro" label="Einleitung" :optional="true" :rows="3" maxlength="1000" :value="$form->intro" />
        </x-vdbs.forms.form-section>
        <x-slot:actions>
            <x-vdbs.actions.button type="submit" icon="check">Kopf speichern</x-vdbs.actions.button>
        </x-slot:actions>
    </x-vdbs.forms.form>
        </div>
    </details>

    <h2 style="font-size:var(--font-size-h3);margin-top:var(--space-8)">Fragen</h2>

    @if ($rows->isEmpty())
        <x-vdbs.feedback.empty-state title="Keine Fragen" icon="message-square">
            <p>Dieses Formular hat noch keine Fragen. Legen Sie unten die erste an.</p>
        </x-vdbs.feedback.empty-state>
    @else
        <x-vdbs.data.table caption="Fragen" :columns="[['key' => 'position', 'label' => 'Platz'], ['key' => 'group', 'label' => 'Gruppe'], ['key' => 'text', 'label' => 'Frage'], ['key' => 'type', 'label' => 'Typ'], ['key' => 'required', 'label' => 'Pflicht'], ['key' => 'answers', 'label' => 'Angaben'], ['key' => 'actions', 'label' => 'Aktion']]">
            @foreach ($rows as $row)
                @php($question = $row['question'])
                <tr>
                    <td>{{ $row['position'] }}</td>
                    <td>{{ $question['group'] ?? '–' }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($question['text'], 90) }}</td>
                    <td style="white-space:nowrap">{{ $types[$question['type']] ?? $question['type'] }}</td>
                    <td>{{ ! empty($question['required']) ? 'ja' : 'nein' }}</td>
                    <td>
                        @if (in_array($question['type'], ['single', 'choice', 'multi'], true))
                            {{ count($question['options'] ?? []) }} Antworten, {{ ($question['display'] ?? 'list') === 'dropdown' ? 'Dropdown' : 'Liste' }}
                        @elseif ($question['type'] === 'scale')
                            {{ $question['steps'] ?? 5 }} Stufen
                        @else
                            –
                        @endif
                    </td>
                    <td style="white-space:nowrap">
                        <x-vdbs.actions.button variant="text" size="s" icon="pencil" :href="route('feedback-forms.questions.edit', [$form, $question['id']])">Bearbeiten</x-vdbs.actions.button>
                    </td>
                </tr>
            @endforeach
        </x-vdbs.data.table>
    @endif

    <x-vdbs.forms.form :action="route('feedback-forms.update', $form)" method="put" :summary="false" style="margin-top:var(--space-6)">
        <x-vdbs.forms.form-section title="Neue Frage">
            <x-vdbs.forms.form-grid :columns="2">
                <x-vdbs.forms.input name="new_text" label="Fragetext" :optional="true" maxlength="300" />
                <x-vdbs.forms.input name="new_group" label="Gruppe" :optional="true" maxlength="100" list="fb-groups-new" hint="Gleicher Name wie bei anderen Fragen: gleiche Seite." />
                <datalist id="fb-groups-new">@foreach (collect($form->questions)->pluck('group')->filter()->unique() as $groupName)<option value="{{ $groupName }}"></option>@endforeach</datalist>
                <x-vdbs.forms.select name="new_type" label="Fragetyp" :optional="true" placeholder="Bitte wählen" :options="$offered" data-vdbs-type-select />
            </x-vdbs.forms.form-grid>
            <div data-vdbs-types="single multi">
                @include('feedback._options', ['name' => 'new_options', 'values' => []])
                <x-vdbs.forms.select name="new_display" label="Darstellung bei Auswahl" :optional="true" :options="$displays" />
            </div>
            <div data-vdbs-types="scale">
                <x-vdbs.forms.select name="new_steps" label="Stufen bei Skala" :optional="true" :options="array_combine($steps, $steps)" />
            </div>
        </x-vdbs.forms.form-section>
        <x-slot:actions>
            <x-vdbs.actions.button type="submit" icon="plus">Frage hinzufügen</x-vdbs.actions.button>
        </x-slot:actions>
    </x-vdbs.forms.form>

    <details style="margin-top:var(--space-6)">
        <summary style="cursor:pointer;font-weight:var(--font-weight-medium)">Weitere Aktionen</summary>
        <div style="margin-top:var(--space-4)">
    <form method="post" action="{{ route('feedback-forms.reset', $form) }}" style="margin-top:var(--space-6)" onsubmit="return confirm('Das Formular auf den Standard zurücksetzen? Es entsteht eine neue Fassung.')">@csrf
        <x-vdbs.actions.button type="submit" variant="secondary" icon="refresh-cw">Auf Standard zurücksetzen</x-vdbs.actions.button>
    </form>
        </div>
    </details>
</x-layouts.app>
