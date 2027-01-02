@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => $area->label()]];
    $lead = match ($area) {
        \App\Support\PortalAreas::Teamende => 'Seminare, dein Profil und deine Einarbeitung.',
        \App\Support\PortalAreas::Koordination => 'Schulen, Teamende, Seminare und Veranstaltungen.',
        \App\Support\PortalAreas::Geschaeftsstelle => 'Nutzer, Anträge, Artikel, Seiten und Personen.',
        \App\Support\PortalAreas::Admins => 'Technischer Betrieb: Zustand, Aufgaben, Protokoll und Design-Bibliothek.',
        default => 'Die Seiten dieses Bereichs.',
    };
@endphp

<x-layouts.app :title="$area->label()" width="wide">
    <x-vdbs.layout.page-header :title="'Bereich '.$area->label()" :lead="$lead" :breadcrumb="$crumbs" />

    @include('portal._tasks', ['area' => $area])

    <section aria-labelledby="pages-heading">
        <h2 id="pages-heading">Seiten</h2>

        @if ($pages === [])
            <p>In diesem Bereich gibt es für Sie zurzeit keine weiteren Seiten.</p>
        @else
            <x-vdbs.data.record-list label="Seiten in diesem Bereich">
                @foreach ($pages as $page)
                    @if ($page['group'])
                        <li class="vdbs-record-item">
                            <div class="vdbs-record-item__main">
                                <p class="vdbs-record-item__title">{{ $page['label'] }}</p>

                                @if ($page['children'] !== [])
                                    <x-vdbs.data.record-list :label="$page['label']">
                                        @foreach ($page['children'] as $child)
                                            <x-vdbs.data.record-item :title="$child['label']" :href="$child['href']" :description="$child['description'] ?? null" />
                                        @endforeach
                                    </x-vdbs.data.record-list>
                                @endif
                            </div>
                        </li>
                    @else
                        <x-vdbs.data.record-item :title="$page['label']" :href="$page['href']" :description="$page['description']" />
                    @endif
                @endforeach
            </x-vdbs.data.record-list>
        @endif
    </section>
</x-layouts.app>
