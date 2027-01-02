@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Koordination'], ['label' => 'Seminare', 'href' => route('seminars.overview')], ['label' => 'Termine']];
    $total = $sessions->total();
    $count = $total === 1 ? '1 Termin' : $total.' Termine';
    $scopeOptions = ['kommend' => 'Kommende Termine', 'alle' => 'Alle Termine'];
@endphp

<x-layouts.app title="Termine" width="wide">
    <x-vdbs.layout.page-header title="Termine" :breadcrumb="$crumbs" />

    @include('seminars._nav', ['current' => 'sessions'])

    <form method="get" role="search" class="vdbs-toolbar-form" style="display:flex;flex-wrap:wrap;gap:var(--space-3);align-items:flex-end;margin-bottom:var(--space-4)">
        <x-vdbs.forms.input name="q" label="Suche" type="search" :value="$search" placeholder="Seminar, Nummer, Schule oder Raum" :labelHidden="true" width="30" />
        <x-vdbs.forms.select name="zeitraum" label="Zeitraum" :options="$scopeOptions" :value="$scope" />
        <x-vdbs.actions.button type="submit" variant="secondary">Anwenden</x-vdbs.actions.button>
        <p style="margin:0;align-self:center;color:var(--text-muted)">{{ $count }}</p>
    </form>

    @if ($sessions->isEmpty())
        <x-vdbs.feedback.empty-state title="Keine Termine gefunden" icon="clock">
            <p>Zu dieser Auswahl gibt es keine Termine. Wählen Sie „Alle Termine“ oder ändern Sie die Suche.</p>
        </x-vdbs.feedback.empty-state>
    @else
        <x-vdbs.data.table caption="Termine" :columns="[['key' => 'period', 'label' => 'Zeitraum'], ['key' => 'seminar', 'label' => 'Seminar'], ['key' => 'school', 'label' => 'Schule'], ['key' => 'place', 'label' => 'Raum und Ort'], ['key' => 'status', 'label' => 'Stand']]">
            @foreach ($sessions as $session)
                <tr>
                    <td>{{ $session->period() }}</td>
                    <td><a href="{{ route('seminars.show', $session->seminar) }}">{{ $session->seminar->title }}</a> <span style="color:var(--text-muted)">{{ $session->seminar->number }}</span></td>
                    <td>{{ $session->seminar->partner?->name ?? 'Großveranstaltung' }}</td>
                    <td>{{ $session->placeName() ?? '–' }}</td>
                    <td><x-vdbs.data.badge :tone="$session->seminar->status->tone()">{{ $session->seminar->status->label() }}</x-vdbs.data.badge></td>
                </tr>
            @endforeach
        </x-vdbs.data.table>
        <div style="margin-top:var(--space-4)"><x-vdbs.navigation.pagination :paginator="$sessions" /></div>
    @endif
</x-layouts.app>
