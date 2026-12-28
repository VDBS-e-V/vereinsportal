@php
    $editing = $seminar !== null;
    $heading = $editing ? 'Seminar bearbeiten' : 'Seminar anlegen';
    $crumbs = array_values(array_filter([
        ['label' => 'Start', 'href' => route('home')],
        ['label' => 'Koordination'],
        ['label' => 'Seminare', 'href' => route('seminars.index')],
        $editing ? ['label' => $seminar->title, 'href' => route('seminars.show', $seminar)] : null,
        ['label' => $editing ? 'Bearbeiten' : 'Anlegen'],
    ]));
    // Anlegen: vier Schritte mit Assistent. Bearbeiten: dieselben Angaben untereinander ohne Schrittanzeige.
    $steps = ['Schule und Leistung', 'Zuständigkeit', 'Details', 'Prüfen und anlegen'];
    $step = fn (int $number): string => $editing ? '' : 'data-vdbs-step data-vdbs-step-title="'.e($steps[$number - 1]).'"';
@endphp

<x-layouts.app :title="$heading" width="medium">
    <x-vdbs.layout.page-header :title="$heading" :breadcrumb="$crumbs" />

    <x-vdbs.forms.form :action="$editing ? route('seminars.update', $seminar) : route('seminars.store')" :method="$editing ? 'put' : 'post'" :summary="false" data-vdbs-wizard>
        {{-- Schritt 1: Schule und Leistung --}}
        <div {!! $step(1) !!}>
            @unless ($editing)
                <x-vdbs.navigation.stepper class="vdbs-js-block" :steps="$steps" :current="1" label="Schritte des Seminars" />
            @endunless

            <x-vdbs.forms.form-section title="Schule und Leistung">
                <x-vdbs.forms.input name="title" label="Titel" :required="true" :value="$values['title'] ?? null" hint="z. B. SV-Tage Herbst 2026" data-vdbs-review-label="Titel" />
                <x-vdbs.forms.form-grid :columns="2">
                    <x-vdbs.forms.select name="type" label="Leistung" :required="true" :options="$typeOptions" :value="$values['type'] ?? null" hint="Art des Seminars" data-vdbs-review-label="Leistung" />
                    <x-vdbs.forms.select name="partner_id" label="Schule" placeholder="Bitte wählen" :optional="true" :options="$partnerOptions" :value="$values['partner_id'] ?? null" hint="Pflicht, außer bei einer Großveranstaltung. Die Koordination der Schule steht in der Auswahl." data-vdbs-review-label="Schule" />
                </x-vdbs.forms.form-grid>
                <x-vdbs.forms.checkbox name="large_event" label="Großveranstaltung (keine einzelne Schule; wird später gesondert geplant)" :checked="(bool) ($values['large_event'] ?? false)" data-vdbs-review-label="Großveranstaltung" />
            </x-vdbs.forms.form-section>

            @unless ($editing)
                <div class="vdbs-btn-group">
                    <x-vdbs.actions.button type="button" variant="primary" size="m" class="vdbs-js-only" data-vdbs-step-next>Weiter</x-vdbs.actions.button>
                </div>
            @endunless
        </div>

        {{-- Schritt 2: Zuständigkeit --}}
        <div {!! $step(2) !!}>
            @unless ($editing)
                <x-vdbs.navigation.stepper class="vdbs-js-block" :steps="$steps" :current="2" label="Schritte des Seminars" />
            @endunless

            <x-vdbs.forms.form-section title="Zuständigkeit">
                <x-vdbs.forms.select name="coordination_id" label="Zuständige Koordination (nur bei Großveranstaltung)" placeholder="Übernimmt die Koordination der Schule" :optional="true" :options="$coordinationOptions" :value="$values['coordination_id'] ?? null" hint="Eine Schule gehört zu genau einer Koordination. Bei einer Schule übernehmen wir deren Koordination automatisch." data-vdbs-review-label="Zuständige Koordination" />
                <x-vdbs.forms.select name="cost_center" label="Kostenstelle" :optional="true" placeholder="Keine" :options="$costCenterOptions" :value="$values['cost_center'] ?? null" hint="Aus der Kostenstellenliste der Anträge. Anträge zu diesem Seminar übernehmen sie, wenn niemand eine andere wählt." data-vdbs-review-label="Kostenstelle" />
            </x-vdbs.forms.form-section>

            @unless ($editing)
                <div class="vdbs-btn-group">
                    <x-vdbs.actions.button type="button" variant="secondary" size="m" class="vdbs-js-only" data-vdbs-step-prev>Zurück</x-vdbs.actions.button>
                    <x-vdbs.actions.button type="button" variant="primary" size="m" class="vdbs-js-only" data-vdbs-step-next>Weiter</x-vdbs.actions.button>
                </div>
            @endunless
        </div>

        {{-- Schritt 3: Details, Termine kommen nach dem Anlegen --}}
        <div {!! $step(3) !!}>
            @unless ($editing)
                <x-vdbs.navigation.stepper class="vdbs-js-block" :steps="$steps" :current="3" label="Schritte des Seminars" />
            @endunless

            <x-vdbs.forms.form-section title="Details">
                @if ($editing)
                    <x-vdbs.forms.input name="number_display" label="Seminarnummer" :value="$seminar->number" :readonly="true" hint="Wird beim Anlegen vergeben und lässt sich nicht ändern." />
                @endif
                <x-vdbs.forms.form-grid :columns="2">
                    <x-vdbs.forms.input name="grade_level" label="Klassenstufe" :optional="true" :value="$values['grade_level'] ?? null" hint="z. B. Klasse 7 bis 10" data-vdbs-review-label="Klassenstufe" />
                    <x-vdbs.forms.input name="expected_participants" label="Erwartete Teilnehmende" type="number" min="1" max="2000" :optional="true" :value="$values['expected_participants'] ?? null" data-vdbs-review-label="Erwartete Teilnehmende" />
                    <x-vdbs.forms.input name="classes_count" label="Anzahl Klassen oder Gruppen" type="number" min="1" max="200" :optional="true" :value="$values['classes_count'] ?? null" data-vdbs-review-label="Klassen oder Gruppen" />
                </x-vdbs.forms.form-grid>
                <x-vdbs.forms.input name="location_notes" label="Räume und Hinweise zum Ort" :optional="true" maxlength="500" :value="$values['location_notes'] ?? null" hint="Anreise, Raum, Ansprechperson vor Ort" data-vdbs-review-label="Räume und Hinweise" />
            </x-vdbs.forms.form-section>

            <x-vdbs.forms.form-section title="Honorar">
                <x-vdbs.forms.form-grid :columns="2">
                    <x-vdbs.forms.input name="honorarium" label="Honorar je Teamende (Euro)" :optional="true" maxlength="12" :value="$values['honorarium'] ?? null" hint="Betrag je Person und Seminar, z. B. 150,00. Wird in den Vertrag jeder bestätigten Person übernommen." data-vdbs-review-label="Honorar je Person" />
                    <x-vdbs.forms.input name="leader_rate" label="Zuschlag Seminarleitung (Euro)" :optional="true" maxlength="12" :value="$values['leader_rate'] ?? null" hint="Zusätzlich je Person, die die Seminarleitung übernimmt. Leer, wenn es keinen Zuschlag gibt." data-vdbs-review-label="Zuschlag Seminarleitung" />
                </x-vdbs.forms.form-grid>
            </x-vdbs.forms.form-section>

            @unless ($editing)
                <div class="vdbs-btn-group">
                    <x-vdbs.actions.button type="button" variant="secondary" size="m" class="vdbs-js-only" data-vdbs-step-prev>Zurück</x-vdbs.actions.button>
                    <x-vdbs.actions.button type="button" variant="primary" size="m" class="vdbs-js-only" data-vdbs-step-next>Weiter</x-vdbs.actions.button>
                </div>
            @endunless
        </div>

        {{-- Schritt 4: Notizen und Prüfen --}}
        <div {!! $step(4) !!}>
            @unless ($editing)
                <x-vdbs.navigation.stepper class="vdbs-js-block" :steps="$steps" :current="4" label="Schritte des Seminars" />
            @endunless

            <x-vdbs.forms.form-section title="Notizen">
                <x-vdbs.forms.textarea name="notes" label="Notiz" :optional="true" :rows="6" :rich="true" :value="$values['notes'] ?? null" />
            </x-vdbs.forms.form-section>

            @unless ($editing)
                <div class="vdbs-js-block" data-vdbs-review>
                    <h3 style="font-size:var(--font-size-h4)">Prüfen Sie die Angaben</h3>
                    <dl data-vdbs-review-list></dl>
                </div>

                <div class="vdbs-btn-group">
                    <x-vdbs.actions.button type="button" variant="secondary" size="m" class="vdbs-js-only" data-vdbs-step-prev>Zurück</x-vdbs.actions.button>
                    <x-vdbs.actions.button type="submit" icon="save">Seminar anlegen</x-vdbs.actions.button>
                    <x-vdbs.actions.button variant="text" :href="route('seminars.index')">Abbrechen</x-vdbs.actions.button>
                </div>
            @endunless
        </div>

        @if ($editing)
            <x-slot:actions>
                <x-vdbs.actions.button type="submit" icon="save">Speichern</x-vdbs.actions.button>
                <x-vdbs.actions.button variant="text" :href="route('seminars.show', $seminar)">Abbrechen</x-vdbs.actions.button>
            </x-slot:actions>
        @endif
    </x-vdbs.forms.form>
</x-layouts.app>
