@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Koordination'], ['label' => 'Seminare', 'href' => route('seminars.index')], ['label' => $seminar->title, 'href' => route('seminars.show', $seminar)], ['label' => 'Feedback']];
    $anonymizable = collect($results)->reject(fn (array $result): bool => $result['link']->anonymized_at !== null);
    $anonymizeOptions = $anonymizable->mapWithKeys(fn (array $result): array => [$result['link']->id => $result['link']->audienceLabel().($result['link']->label ? ' · '.$result['link']->label : '').' · '.$result['count'].' Antworten'])->all();
@endphp
<x-layouts.app title="Feedback zum Seminar" width="wide">
    <x-vdbs.layout.page-header title="Feedback zum Seminar" :lead="$seminar->number.' '.$seminar->title" :breadcrumb="$crumbs">
        @can('feedback.manage')
            @if ($anonymizable->isNotEmpty())
                <x-slot:actions>
                    <x-vdbs.actions.button variant="secondary" icon="trash-2" data-vdbs-dialog-open="anonymize-dialog">Links anonymisieren …</x-vdbs.actions.button>
                </x-slot:actions>
            @endif
        @endcan
    </x-vdbs.layout.page-header>

    @if ($results === [])
        <x-vdbs.feedback.empty-state title="Noch kein Feedbacklink" icon="info">
            <p>Legen Sie auf der Seminarseite Links für Klassen, Lehrkräfte oder Teamende an.</p>
            <x-slot:actions><x-vdbs.actions.button :href="route('seminars.show', $seminar)" variant="secondary">Zur Seminarseite</x-vdbs.actions.button></x-slot:actions>
        </x-vdbs.feedback.empty-state>
    @else
        <x-vdbs.feedback.alert variant="info">Die Ergebnisse erscheinen je Link, sobald genug Antworten da sind. Anonymisieren löscht die Einzelantworten und Texte dauerhaft; es bleiben nur Zahlen.</x-vdbs.feedback.alert>

        @foreach ($results as $result)
            @include('feedback._result', ['result' => $result])
        @endforeach

        @can('feedback.manage')
            @if ($anonymizable->isNotEmpty())
                <x-vdbs.overlays.confirm-dialog id="anonymize-dialog" title="Links anonymisieren?" variant="danger" :action="route('feedback-eval.anonymize', $seminar)" confirm-label="Anonymisieren">
                    <p>Die Einzelantworten, Texte und Namen der gewählten Links werden gelöscht. Das lässt sich nicht rückgängig machen. Zahlen bleiben im Archiv.</p>
                    <x-slot:fields>
                        <x-vdbs.forms.checkbox-group name="ids" legend="Welche Links?" :options="$anonymizeOptions" :required="true" />
                    </x-slot:fields>
                </x-vdbs.overlays.confirm-dialog>
            @endif
        @endcan
    @endif
</x-layouts.app>
