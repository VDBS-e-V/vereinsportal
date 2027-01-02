@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Koordination'], ['label' => 'Seminare', 'href' => route('seminars.overview')], ['label' => 'Anlegen']];
    $last = count($steps);
    $typeLabel = \App\Modules\Seminars\Enums\SeminarType::tryFrom((string) ($values['type'] ?? ''))?->label();
    $schoolLabel = filled($values['partner_id'] ?? null) ? ($schoolOptions[$values['partner_id']] ?? null) : null;
    $coordinationLabel = filled($values['coordination_id'] ?? null) ? ($coordinationOptions[$values['coordination_id']] ?? null) : null;
    $honorarium = $values['honorarium'] ?? null;
    $leaderRate = $values['leader_rate'] ?? null;
@endphp

<x-layouts.app title="Seminar anlegen" width="medium">
    <x-vdbs.layout.page-header title="Seminar anlegen" :breadcrumb="$crumbs" />

    <x-vdbs.navigation.stepper :steps="$steps" :current="$step" label="Schritte des Seminars" style="margin-bottom:var(--space-6)" />

    <x-vdbs.forms.error-summary />

    @if ($step === 1)
        <x-vdbs.forms.form :action="route('seminars.create.step', 1)" :summary="false">
            @include('seminars._step-school')
            <x-slot:actions>
                <x-vdbs.actions.button type="submit" icon="arrow-right">Weiter</x-vdbs.actions.button>
                <x-vdbs.actions.button variant="text" :href="route('seminars.overview')">Abbrechen</x-vdbs.actions.button>
            </x-slot:actions>
        </x-vdbs.forms.form>
    @elseif ($step === 2)
        <x-vdbs.forms.form :action="route('seminars.create.step', 2)" :summary="false">
            @include('seminars._step-details')
            <x-slot:actions>
                <x-vdbs.actions.button type="submit" icon="arrow-right">Weiter</x-vdbs.actions.button>
                <x-vdbs.actions.button variant="secondary" :href="route('seminars.create', 1)">Zurück</x-vdbs.actions.button>
            </x-slot:actions>
        </x-vdbs.forms.form>
    @else
        <x-vdbs.forms.form :action="route('seminars.store')" :summary="false">
            <x-vdbs.forms.form-section title="Prüfen Sie die Angaben">
                <x-vdbs.data.detail-list>
                    <x-vdbs.data.detail-item label="Titel">{{ $values['title'] ?? '–' }}</x-vdbs.data.detail-item>
                    <x-vdbs.data.detail-item label="Leistung">{{ $typeLabel ?? '–' }}</x-vdbs.data.detail-item>
                    <x-vdbs.data.detail-item label="Schule">{{ $schoolLabel ?? (($values['large_event'] ?? false) ? 'Großveranstaltung' : '–') }}</x-vdbs.data.detail-item>
                    @if ($values['large_event'] ?? false)
                        <x-vdbs.data.detail-item label="Zuständige Koordination">{{ $coordinationLabel ?? '–' }}</x-vdbs.data.detail-item>
                    @endif
                    <x-vdbs.data.detail-item label="Klassenstufe">{{ $values['grade_level'] ?? '–' }}</x-vdbs.data.detail-item>
                    <x-vdbs.data.detail-item label="Erwartete Teilnehmende">{{ $values['expected_participants'] ?? '–' }}</x-vdbs.data.detail-item>
                    <x-vdbs.data.detail-item label="Honorar je Person">{{ filled($honorarium) ? $honorarium.' €' : 'noch offen' }}</x-vdbs.data.detail-item>
                </x-vdbs.data.detail-list>
                <x-vdbs.forms.textarea name="notes" label="Notiz" :optional="true" :rows="5" :rich="true" :value="$values['notes'] ?? null" />
            </x-vdbs.forms.form-section>
            <x-slot:actions>
                <x-vdbs.actions.button type="submit" icon="save">Seminar anlegen</x-vdbs.actions.button>
                <x-vdbs.actions.button variant="secondary" :href="route('seminars.create', 2)">Zurück</x-vdbs.actions.button>
                <x-vdbs.actions.button variant="text" :href="route('seminars.overview')">Abbrechen</x-vdbs.actions.button>
            </x-slot:actions>
        </x-vdbs.forms.form>
    @endif
</x-layouts.app>
