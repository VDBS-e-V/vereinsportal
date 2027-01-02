@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Koordination'], ['label' => 'Seminare', 'href' => route('seminars.overview')], ['label' => 'Räume']];
    $total = $rooms->total();
@endphp

<x-layouts.app title="Räume" width="wide">
    <x-vdbs.layout.page-header title="Räume" :breadcrumb="$crumbs">
        <x-slot:actions>
            @if ($canManage)
                <x-vdbs.actions.button :href="route('seminar-rooms.create')" icon="plus">Raum anlegen</x-vdbs.actions.button>
            @endif
        </x-slot:actions>
    </x-vdbs.layout.page-header>

    @include('seminars._nav', ['current' => 'rooms'])

    <form method="get" role="search" style="display:flex;flex-wrap:wrap;gap:var(--space-3);align-items:flex-end;margin-bottom:var(--space-4)">
        <x-vdbs.forms.input name="q" label="Suche" type="search" :value="$search" placeholder="Name, Straße oder Ort" :labelHidden="true" width="30" />
        <x-vdbs.actions.button type="submit" variant="secondary">Suchen</x-vdbs.actions.button>
        <p style="margin:0;align-self:center;color:var(--text-muted)">{{ $total === 1 ? '1 Raum' : $total.' Räume' }}</p>
    </form>

    @if ($rooms->isEmpty())
        <x-vdbs.feedback.empty-state title="Keine Räume gefunden" icon="map-pin">
            <p>@if ($search !== '') Zu dieser Suche gibt es keinen Raum. @else Es sind noch keine Räume angelegt. @endif</p>
            @if ($canManage && $search === '')
                <x-slot:actions><x-vdbs.actions.button :href="route('seminar-rooms.create')" icon="plus">Raum anlegen</x-vdbs.actions.button></x-slot:actions>
            @endif
        </x-vdbs.feedback.empty-state>
    @else
        <x-vdbs.data.table caption="Räume" :columns="[['key' => 'name', 'label' => 'Name des Ortes'], ['key' => 'place', 'label' => 'Anschrift'], ['key' => 'capacity', 'label' => 'Plätze'], ['key' => 'state', 'label' => 'Stand'], ['key' => 'action', 'label' => 'Aktion']]">
            @foreach ($rooms as $room)
                <tr>
                    <td>{{ $room->name }}</td>
                    <td>{{ collect([$room->street, trim(($room->postal_code ?? '').' '.($room->city ?? ''))])->filter()->implode(', ') ?: '–' }}</td>
                    <td>{{ $room->capacity ?? '–' }}</td>
                    <td><x-vdbs.data.badge :tone="$room->active ? 'success' : 'neutral'">{{ $room->active ? 'Aktiv' : 'Inaktiv' }}</x-vdbs.data.badge></td>
                    <td>@if ($canManage)<a href="{{ route('seminar-rooms.edit', $room) }}">Bearbeiten</a>@endif</td>
                </tr>
            @endforeach
        </x-vdbs.data.table>
        <div style="margin-top:var(--space-4)"><x-vdbs.navigation.pagination :paginator="$rooms" /></div>
    @endif
</x-layouts.app>
