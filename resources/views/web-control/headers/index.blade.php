@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Admins', 'href' => route('admins.home')], ['label' => 'Web Controll', 'href' => route('web-control.headers.index')], ['label' => 'Headers']];
@endphp

<x-layouts.app title="Headers" width="wide">
    <x-vdbs.layout.page-header title="Headers" :breadcrumb="$crumbs" />

    <section aria-labelledby="menus-title" style="margin-top:var(--space-4)">
        <h2 id="menus-title" style="font-size:var(--font-size-h3)">Menübereiche</h2>
        <x-vdbs.data.table caption="Menübereiche" :columns="[['key' => 'label', 'label' => 'Menübereich'], ['key' => 'count', 'label' => 'Einträge'], ['key' => 'action', 'label' => 'Aktion']]">
            @foreach ($areas as $area)
                <tr>
                    <td>{{ $area['label'] }}</td>
                    <td>{{ $area['count'] }}</td>
                    <td>
                        <x-vdbs.actions.button variant="text" :href="route('web-control.headers.edit', $area['key'])" icon="pencil">Menü bearbeiten</x-vdbs.actions.button>
                    </td>
                </tr>
            @endforeach
        </x-vdbs.data.table>
    </section>
</x-layouts.app>
