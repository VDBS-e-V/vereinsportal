{{-- Unterseite „Übersicht“: Angaben zum Seminar und Honorar. --}}
<x-vdbs.layout.grid :columns="2" align="start">
    <section aria-labelledby="seminar-heading">
        <h2 id="seminar-heading" style="font-size:var(--font-size-h3)">Seminar</h2>
        <x-vdbs.data.detail-list layout="inline">
            <x-vdbs.data.detail-item label="Nummer">{{ $seminar->number }}</x-vdbs.data.detail-item>
            <x-vdbs.data.detail-item label="Titel">{{ $seminar->title }}</x-vdbs.data.detail-item>
            <x-vdbs.data.detail-item label="Leistung">{{ $seminar->type->label() }}</x-vdbs.data.detail-item>
            <x-vdbs.data.detail-item label="Schule">@if ($seminar->partner)<a href="{{ route('partners.show', $seminar->partner) }}">{{ $seminar->partner->name }}</a>@else Großveranstaltung @endif</x-vdbs.data.detail-item>
            <x-vdbs.data.detail-item label="Klassenstufe">{{ $seminar->grade_level }}</x-vdbs.data.detail-item>
            <x-vdbs.data.detail-item label="Erwartete Teilnehmende">{{ $seminar->expected_participants }}</x-vdbs.data.detail-item>
            <x-vdbs.data.detail-item label="Hinweise zum Ort">{{ $seminar->location_notes }}</x-vdbs.data.detail-item>
            <x-vdbs.data.detail-item label="Zuständige Koordination">{{ $seminar->coordination ? $seminar->coordination->name.' · '.$seminar->coordination->email : '–' }}</x-vdbs.data.detail-item>
            <x-vdbs.data.detail-item label="Status">{{ $seminar->status->label() }}</x-vdbs.data.detail-item>
        </x-vdbs.data.detail-list>

        @if (filled($seminar->notes))
            <h3 style="margin-top:var(--space-6);font-size:var(--font-size-h4)">Notiz</h3>
            <x-vdbs.content.prose>{!! rich_text($seminar->notes) !!}</x-vdbs.content.prose>
        @endif

        <p style="color:var(--text-muted);font-size:var(--font-size-small)">
            Angelegt am {{ $seminar->created_at?->format('d.m.Y') }}@if ($seminar->createdBy) von {{ $person($seminar->createdBy) }}@endif.
        </p>
    </section>

    <section aria-labelledby="honorar-heading">
        <h2 id="honorar-heading" style="font-size:var(--font-size-h3)">Honorar</h2>
        @if ($seminar->honorarium_cents === null)
            <p>Noch kein Honorar eingetragen. Ohne Honorar lässt sich das Seminar nicht ausschreiben und nicht bestätigen.</p>
        @else
            <x-vdbs.data.detail-list>
                <x-vdbs.data.detail-item label="Je Person">{{ \App\Modules\Seminars\Support\Money::format($seminar->honorarium_cents) }}</x-vdbs.data.detail-item>
                @if ($seminar->leader_rate_cents !== null)
                    <x-vdbs.data.detail-item label="Zuschlag Seminarleitung">{{ \App\Modules\Seminars\Support\Money::format($seminar->leader_rate_cents) }} je Person</x-vdbs.data.detail-item>
                @endif
            </x-vdbs.data.detail-list>
        @endif
    </section>
</x-vdbs.layout.grid>
