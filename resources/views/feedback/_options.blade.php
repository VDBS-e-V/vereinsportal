{{-- Antworten einer Auswahlfrage als Zeilen (Name $name[], z. B. options oder new_options). $values ist die Liste der vorhandenen Antworten.
    Zwei leere Zeilen mehr, damit man gleich ergänzen kann. Ohne JavaScript bleiben die Zeilen stehen; Hinzufügen und Entfernen brauchen JavaScript. --}}
@php
    $values = array_values((array) $values);
    $rows = array_merge($values, ['', '']);
@endphp

<div data-vdbs-repeater data-vdbs-repeater-next="{{ count($rows) }}" style="margin-bottom:var(--space-4)">
    <p class="vdbs-hint" style="margin:0 0 var(--space-3)">Eine Zeile je Antwort. Mindestens zwei, höchstens zwölf.</p>

    <div data-vdbs-repeater-items>
        @foreach ($rows as $i => $value)
            <div data-vdbs-repeater-row style="display:flex;gap:var(--space-3);align-items:flex-end;margin-bottom:var(--space-3)">
                <div style="flex:1">
                    <x-vdbs.forms.input :id="$name.'-'.$i" :name="$name.'[]'" label="Antwort {{ $i + 1 }}" :labelHidden="true" maxlength="100" :value="$value" />
                </div>
                <x-vdbs.actions.button type="button" variant="text" size="s" class="vdbs-js-only" data-vdbs-repeater-remove>Entfernen</x-vdbs.actions.button>
            </div>
        @endforeach
    </div>

    <template data-vdbs-repeater-template>
        <div data-vdbs-repeater-row style="display:flex;gap:var(--space-3);align-items:flex-end;margin-bottom:var(--space-3)">
            <div style="flex:1">
                <x-vdbs.forms.input :id="$name.'-__INDEX__'" :name="$name.'[]'" label="Antwort" :labelHidden="true" maxlength="100" />
            </div>
            <x-vdbs.actions.button type="button" variant="text" size="s" class="vdbs-js-only" data-vdbs-repeater-remove>Entfernen</x-vdbs.actions.button>
        </div>
    </template>

    <x-vdbs.actions.button type="button" variant="secondary" size="m" class="vdbs-js-only" data-vdbs-repeater-add icon="plus">Antwort hinzufügen</x-vdbs.actions.button>
</div>
