@php
    $current = $current ?? null;
    $items = [
        ['label' => 'Übersicht', 'href' => route('seminars.overview'), 'current' => $current === 'overview', 'icon' => 'layout-dashboard'],
        ['label' => 'Seminare', 'href' => route('seminars.index'), 'current' => $current === 'seminars', 'icon' => 'calendar'],
        ['label' => 'Termine', 'href' => route('seminars.sessions.index'), 'current' => $current === 'sessions', 'icon' => 'clock'],
        ['label' => 'Räume', 'href' => route('seminar-rooms.index'), 'current' => $current === 'rooms', 'icon' => 'map-pin'],
    ];
@endphp

<x-vdbs.navigation.tab-nav :items="$items" label="Bereiche der Seminarplanung" style="margin-bottom:var(--space-6)" />
