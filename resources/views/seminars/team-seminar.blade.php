@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Teamende'], ['label' => 'Seminare', 'href' => route('seminar-applications.index')], ['label' => $seminar->title]];
    $isLead = $application->is_lead;
@endphp

<x-layouts.app title="{{ $seminar->title }}" width="medium">
    <x-vdbs.layout.page-header :title="$seminar->title" lead="Ihre Termine, Unterlagen und Hinweise zu diesem Seminar." :breadcrumb="$crumbs" />

    @if ($isLead)
        <x-vdbs.feedback.alert variant="info">Sie übernehmen die Seminarleitung vor Ort. Der Bericht zum Seminar wird nach dem letzten Termin von Ihnen eingetragen.</x-vdbs.feedback.alert>
    @endif

    <section aria-labelledby="sessions-heading" style="margin-top:var(--space-6)">
        <h2 id="sessions-heading" style="font-size:var(--font-size-h3)">Termine</h2>
        @if ($seminar->sessions->isEmpty())
            <p>Die Termine stehen noch nicht fest.</p>
        @else
            <ul>
                @foreach ($seminar->sessions as $session)
                    <li>{{ $session->period() }}@if ($session->location) · {{ $session->location }}@endif</li>
                @endforeach
            </ul>
        @endif
        @if ($seminar->partner)
            <p>Schule: {{ $seminar->partner->name }}, {{ $seminar->partner->city }}</p>
        @endif
        @if ($seminar->location_notes)
            <p>Hinweise zum Ort: {{ $seminar->location_notes }}</p>
        @endif
    </section>

    <section aria-labelledby="documents-heading" style="margin-top:var(--space-6)">
        <h2 id="documents-heading" style="font-size:var(--font-size-h3)">Unterlagen</h2>
        @if ($documents->isEmpty())
            <p>Die Unterlagen stehen noch nicht bereit.</p>
        @else
            <ul>
                @foreach ($documents as $document)
                    <li><a href="{{ route('seminar-applications.document', [$seminar, $document]) }}">{{ $document->title }}</a> <small>({{ $document->kindLabel() }})</small></li>
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="evaluation-heading" style="margin-top:var(--space-6)">
        <h2 id="evaluation-heading" style="font-size:var(--font-size-h3)">Bewertung</h2>
        <p>Den Bewertungsbogen für dieses Seminar finden Sie hier, sobald die Koordination ihn freigegeben hat.</p>
    </section>
</x-layouts.app>
