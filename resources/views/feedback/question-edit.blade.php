@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Koordination'], ['label' => 'Feedbackformulare', 'href' => route('feedback-forms.index')], ['label' => $form->audienceLabel(), 'href' => route('feedback-forms.questions', $form)], ['label' => 'Frage '.$position]];
    $currentType = $question['type'];
    // Ältere Fragetypen bleiben als Auswahl sichtbar, bis man sie umstellt.
    $typeOptions = array_key_exists($currentType, $offered) ? $offered : [$currentType => $types[$currentType] ?? $currentType] + $offered;
    $isChoice = in_array($currentType, ['single', 'choice', 'multi'], true);
@endphp
<x-layouts.app :title="'Frage bearbeiten'" width="medium">
    <x-vdbs.layout.page-header title="Frage bearbeiten" :lead="$form->audienceLabel().' · Fassung '.$form->version" :breadcrumb="$crumbs" />

    @error('question')
        <x-vdbs.feedback.alert variant="error">{{ $message }}</x-vdbs.feedback.alert>
    @enderror

    <x-vdbs.forms.form :action="route('feedback-forms.questions.update', [$form, $question['id']])" method="put" :summary="false">
        <x-vdbs.forms.form-section title="Frage">
            <x-vdbs.forms.select name="type" label="Fragetyp" :required="true" :options="$typeOptions" :value="$currentType" data-vdbs-type-select hint="Bestimmt, wie die Frage beantwortet wird. Es erscheinen nur die Einstellungen dieses Typs." />
            <x-vdbs.forms.input name="text" label="Fragetext" :required="true" maxlength="300" :value="$question['text']" />
            <x-vdbs.forms.input name="hint" label="Hinweis" :optional="true" maxlength="300" :value="$question['hint'] ?? ''" />
            <x-vdbs.forms.input name="group" label="Gruppe" :optional="true" maxlength="100" :value="$question['group'] ?? ''" list="fb-groups" hint="Fragen mit demselben Gruppennamen erscheinen nacheinander auf einer Seite. Leer: ohne Gruppe." />
            <datalist id="fb-groups">@foreach ($groupNames as $groupName)<option value="{{ $groupName }}"></option>@endforeach</datalist>
            <x-vdbs.forms.form-grid :columns="2">
                <x-vdbs.forms.input name="position" type="number" label="Platz" min="1" max="99" :required="true" :value="$position" hint="Bestimmt die Reihenfolge im Formular." />
                <x-vdbs.forms.checkbox name="required" label="Pflichtfrage" :checked="! empty($question['required'])" />
            </x-vdbs.forms.form-grid>
        </x-vdbs.forms.form-section>

        <x-vdbs.forms.form-section title="Auswahl" data-vdbs-types="single multi choice">
            @include('feedback._options', ['name' => 'options', 'values' => $isChoice ? ($question['options'] ?? []) : []])
            <x-vdbs.forms.select name="display" label="Darstellung" :options="$displays" :value="$question['display'] ?? 'list'" hint="Untereinander als Liste oder als Dropdown mit Suche." />
        </x-vdbs.forms.form-section>

        <x-vdbs.forms.form-section title="Skala" data-vdbs-types="scale">
            <x-vdbs.forms.select name="steps" label="Stufen der Skala" :options="array_combine($steps, $steps)" :value="$question['steps'] ?? 5" hint="Die Skala zeigt die Stufen als Schieberegler." />
            <x-vdbs.forms.textarea name="labels" label="Beschriftungen (eine pro Stufe, oder leer)" :optional="true" :rich="false" :rows="6" :value="$scaleLabels" hint="Genau so viele Zeilen wie Stufen, von unten nach oben. Leer lassen, dann stehen nur die Zahlen da." />
        </x-vdbs.forms.form-section>

        <x-vdbs.forms.form-section title="Emojiauswahl" data-vdbs-types="emoji">
            <x-vdbs.forms.checkbox name="preselect" label="Mit Vorauswahl (das mittlere Emoji ist schon gewählt)" :checked="! empty($question['preselect'])" />
        </x-vdbs.forms.form-section>

        <x-vdbs.forms.form-section title="Frage entfernen">
            <x-vdbs.forms.checkbox name="remove" label="Diese Frage aus dem Formular entfernen" />
        </x-vdbs.forms.form-section>

        <x-slot:actions>
            <x-vdbs.actions.button type="submit" icon="check">Als neue Fassung speichern</x-vdbs.actions.button>
            <x-vdbs.actions.button variant="text" :href="route('feedback-forms.questions', $form)">Zurück zur Übersicht</x-vdbs.actions.button>
        </x-slot:actions>
    </x-vdbs.forms.form>
</x-layouts.app>
