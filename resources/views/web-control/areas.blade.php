@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Admins', 'href' => route('admins.home')], ['label' => 'Web Controll', 'href' => route('web-control.headers.index')], ['label' => 'Bereiche']];
@endphp

<x-layouts.app title="Bereiche" width="wide">
    <x-vdbs.layout.page-header title="Bereiche" :breadcrumb="$crumbs" />

    <section aria-labelledby="areas-title" style="margin-top:var(--space-4)">
        <h2 id="areas-title" style="font-size:var(--font-size-h3)">Bereiche des Portals</h2>
        <x-vdbs.data.table caption="Bereiche" :columns="[['key' => 'label', 'label' => 'Bereich'], ['key' => 'status', 'label' => 'Status'], ['key' => 'action', 'label' => 'Aktion']]">
            @foreach ($areas as $area)
                <tr>
                    <td>{{ $area['label'] }}</td>
                    <td>
                        @if ($area['locked'])
                            <x-vdbs.data.badge tone="error">Gesperrt</x-vdbs.data.badge>
                        @else
                            <x-vdbs.data.badge tone="success">Offen</x-vdbs.data.badge>
                        @endif
                    </td>
                    <td>
                        <form method="post" action="{{ route('web-control.areas.update') }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="kind" value="area">
                            <input type="hidden" name="key" value="{{ $area['key'] }}">
                            <input type="hidden" name="locked" value="{{ $area['locked'] ? '0' : '1' }}">
                            <x-vdbs.actions.button type="submit" :variant="$area['locked'] ? 'secondary' : 'danger-text'">{{ $area['locked'] ? 'Freigeben' : 'Sperren' }}</x-vdbs.actions.button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-vdbs.data.table>
    </section>

    <section aria-labelledby="pages-title" style="margin-top:var(--space-8)">
        <h2 id="pages-title" style="font-size:var(--font-size-h3)">Einzelne Seiten sperren</h2>
        <p>Gesperrte Seiten erscheinen im Menü nicht und sind für alle außer der Administration nicht erreichbar.</p>

        @foreach ($pages as $areaLabel => $list)
            <h3 style="font-size:var(--font-size-h3); margin-top:var(--space-5)">{{ $areaLabel }}</h3>
            <x-vdbs.data.table :caption="'Seiten im Bereich '.$areaLabel" :columns="[['key' => 'label', 'label' => 'Seite'], ['key' => 'status', 'label' => 'Status'], ['key' => 'action', 'label' => 'Aktion']]">
                @foreach ($list as $page)
                    <tr>
                        <td>{{ $page['label'] }}</td>
                        <td>
                            @if ($page['locked'])
                                <x-vdbs.data.badge tone="error">Gesperrt</x-vdbs.data.badge>
                            @else
                                <x-vdbs.data.badge tone="success">Offen</x-vdbs.data.badge>
                            @endif
                        </td>
                        <td>
                            <form method="post" action="{{ route('web-control.areas.update') }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="kind" value="page">
                                <input type="hidden" name="key" value="{{ $page['key'] }}">
                                <input type="hidden" name="locked" value="{{ $page['locked'] ? '0' : '1' }}">
                                <x-vdbs.actions.button type="submit" :variant="$page['locked'] ? 'secondary' : 'danger-text'">{{ $page['locked'] ? 'Freigeben' : 'Sperren' }}</x-vdbs.actions.button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-vdbs.data.table>
        @endforeach
    </section>

    <section aria-labelledby="connections-title" style="margin-top:var(--space-8)">
        <h2 id="connections-title" style="font-size:var(--font-size-h3)">Externe Anbindungen</h2>
        <p>Externe Systeme erscheinen in der Leiste nach den Bereichen.</p>
        <x-vdbs.actions.button :href="route('web-control.areas.connections.create')" icon="plus">Neue Anbindung</x-vdbs.actions.button>

        @if ($connections->isEmpty())
            <p style="margin-top:var(--space-3)">Noch keine externen Anbindungen.</p>
        @else
            <x-vdbs.data.table caption="Externe Anbindungen" :columns="[['key' => 'label', 'label' => 'Bezeichnung'], ['key' => 'url', 'label' => 'Adresse'], ['key' => 'position', 'label' => 'Position'], ['key' => 'status', 'label' => 'Status'], ['key' => 'actions', 'label' => 'Aktionen']]">
                @foreach ($connections as $link)
                    <tr>
                        <td>{{ $link->label }}</td>
                        <td><code>{{ $link->url }}</code></td>
                        <td>{{ $link->position }}</td>
                        <td>
                            @if ($link->active)
                                <x-vdbs.data.badge tone="success">Aktiv</x-vdbs.data.badge>
                            @else
                                <x-vdbs.data.badge tone="neutral">Ausgeblendet</x-vdbs.data.badge>
                            @endif
                        </td>
                        <td>
                            <x-vdbs.actions.button variant="text" :href="route('web-control.areas.connections.edit', $link)" icon="pencil">Bearbeiten</x-vdbs.actions.button>
                            <form method="post" action="{{ route('web-control.areas.connections.destroy', $link) }}" style="display:inline">
                                @csrf
                                @method('DELETE')
                                <x-vdbs.actions.button type="submit" variant="danger-text" icon="trash">Löschen</x-vdbs.actions.button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-vdbs.data.table>
        @endif
    </section>
</x-layouts.app>
