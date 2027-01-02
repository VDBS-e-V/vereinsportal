@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Koordination'], ['label' => 'Seminare']];
    $total = array_sum($statusCounts);
    $planned = $statusCounts[\App\Modules\Seminars\Enums\SeminarStatus::Scheduled->value] + $statusCounts[\App\Modules\Seminars\Enums\SeminarStatus::Confirmed->value];
    $open = $statusCounts[\App\Modules\Seminars\Enums\SeminarStatus::Request->value] + $statusCounts[\App\Modules\Seminars\Enums\SeminarStatus::Planning->value];
@endphp

<x-layouts.app title="Seminare: Übersicht" width="wide">
    <x-vdbs.layout.page-header title="Seminare" :breadcrumb="$crumbs">
        <x-slot:actions>
            @if ($canManage)
                <x-vdbs.actions.button :href="route('seminars.create')" icon="plus">Seminar anlegen</x-vdbs.actions.button>
            @endif
        </x-slot:actions>
    </x-vdbs.layout.page-header>

    @include('seminars._nav', ['current' => 'overview'])

    <x-vdbs.layout.grid :columns="4" style="margin-bottom:var(--space-8)">
        <x-vdbs.data.stat label="Seminare insgesamt" value="{{ $total }}" icon="calendar" :href="route('seminars.index')" />
        <x-vdbs.data.stat label="Anfrage oder in Planung" value="{{ $open }}" icon="clock" :tone="$open > 0 ? 'warning' : 'neutral'" :href="route('seminars.index', ['status' => 'request'])" />
        <x-vdbs.data.stat label="Terminiert oder bestätigt" value="{{ $planned }}" icon="check" tone="success" :href="route('seminars.index', ['status' => 'scheduled'])" />
        <x-vdbs.data.stat label="Aktive Räume" value="{{ $rooms }}" icon="map-pin" :href="route('seminar-rooms.index')" />
    </x-vdbs.layout.grid>

    <section aria-labelledby="requests-heading">
        <h2 id="requests-heading" style="font-size:var(--font-size-h3)">Neue Anfragen</h2>
        @if ($requests->isEmpty())
            <p>Keine offenen Anfragen.</p>
        @else
            <x-vdbs.data.table caption="Neue Anfragen" :columns="[['key' => 'number', 'label' => 'Nr.'], ['key' => 'title', 'label' => 'Seminar'], ['key' => 'school', 'label' => 'Schule'], ['key' => 'type', 'label' => 'Leistung']]">
                @foreach ($requests as $request)
                    <tr class="vdbs-table__row--link">
                        <td style="white-space:nowrap">{{ $request->number }}</td>
                        <td><a class="vdbs-table__row-link" href="{{ route('seminars.show', $request) }}">{{ $request->title }}</a></td>
                        <td>{{ $request->partner?->name ?? 'Großveranstaltung' }}</td>
                        <td>{{ $request->type->label() }}</td>
                    </tr>
                @endforeach
            </x-vdbs.data.table>
        @endif
    </section>

    <section aria-labelledby="next-heading" style="margin-top:var(--space-8)">
        <h2 id="next-heading" style="font-size:var(--font-size-h3)">Nächste Termine</h2>
        @if ($sessions->isEmpty())
            <p>Es stehen keine Termine an. <a href="{{ route('seminars.sessions.index') }}">Alle Termine ansehen</a></p>
        @else
            <x-vdbs.data.table caption="Nächste Termine" :columns="[['key' => 'period', 'label' => 'Zeitraum'], ['key' => 'seminar', 'label' => 'Seminar'], ['key' => 'place', 'label' => 'Raum und Ort']]">
                @foreach ($sessions as $session)
                    <tr>
                        <td>{{ $session->period() }}</td>
                        <td><a href="{{ route('seminars.show', $session->seminar) }}">{{ $session->seminar->title }}</a></td>
                        <td>{{ $session->placeName() ?? '–' }}</td>
                    </tr>
                @endforeach
            </x-vdbs.data.table>
            <p style="margin-top:var(--space-4)"><a href="{{ route('seminars.sessions.index') }}">Alle Termine ansehen</a></p>
        @endif
    </section>
</x-layouts.app>
