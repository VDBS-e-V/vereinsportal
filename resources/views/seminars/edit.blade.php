@php
    $crumbs = [
        ['label' => 'Start', 'href' => route('home')],
        ['label' => 'Koordination'],
        ['label' => 'Seminare', 'href' => route('seminars.index')],
        ['label' => $seminar->title, 'href' => route('seminars.show', $seminar)],
        ['label' => 'Bearbeiten'],
    ];
    $items = collect($steps)->map(fn (string $label, int $number): array => [
        'label' => $label,
        'href' => route('seminars.edit', [$seminar, $number]),
        'current' => $number === $step,
    ])->values()->all();
@endphp

<x-layouts.app title="Seminar bearbeiten" width="medium">
    <x-vdbs.layout.page-header title="Seminar bearbeiten" :breadcrumb="$crumbs" />

    <x-vdbs.navigation.tab-nav :items="$items" label="Seiten des Seminars" style="margin-bottom:var(--space-6)" />

    <x-vdbs.forms.error-summary />

    @if ($step === 1)
        <x-vdbs.forms.form :action="route('seminars.edit.step', [$seminar, 1])" method="put" :summary="false">
            @include('seminars._step-school')
            <x-slot:actions>
                <x-vdbs.actions.button type="submit" icon="save">Speichern</x-vdbs.actions.button>
                <x-vdbs.actions.button variant="text" :href="route('seminars.show', $seminar)">Zurück zum Seminar</x-vdbs.actions.button>
            </x-slot:actions>
        </x-vdbs.forms.form>
    @elseif ($step === 2)
        <x-vdbs.forms.form :action="route('seminars.edit.step', [$seminar, 2])" method="put" :summary="false">
            @include('seminars._step-details')
            <x-slot:actions>
                <x-vdbs.actions.button type="submit" icon="save">Speichern</x-vdbs.actions.button>
                <x-vdbs.actions.button variant="text" :href="route('seminars.show', $seminar)">Zurück zum Seminar</x-vdbs.actions.button>
            </x-slot:actions>
        </x-vdbs.forms.form>
    @else
        <x-vdbs.forms.form :action="route('seminars.edit.step', [$seminar, 3])" method="put" :summary="false">
            <x-vdbs.forms.form-section title="Notiz">
                <x-vdbs.forms.textarea name="notes" label="Notiz" :optional="true" :rows="8" :rich="true" :value="$values['notes'] ?? null" />
            </x-vdbs.forms.form-section>
            <x-slot:actions>
                <x-vdbs.actions.button type="submit" icon="save">Speichern</x-vdbs.actions.button>
                <x-vdbs.actions.button variant="text" :href="route('seminars.show', $seminar)">Zurück zum Seminar</x-vdbs.actions.button>
            </x-slot:actions>
        </x-vdbs.forms.form>
    @endif
</x-layouts.app>
