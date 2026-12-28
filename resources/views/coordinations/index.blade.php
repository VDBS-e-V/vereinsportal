@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Geschäftsstelle', 'href' => route('office.home')], ['label' => 'Koordinationen']];
    $canManage = \Illuminate\Support\Facades\Gate::allows('coordinations.manage');
@endphp

<x-layouts.app title="Koordinationen" width="wide">
    <x-vdbs.layout.page-header title="Koordinationen" lead="Jede Schule gehört zu genau einer Koordination. Eine Koordination betreut mehrere Schulen und ist für deren Seminare zuständig." :breadcrumb="$crumbs">
        @if ($canManage)
            <x-slot:actions>
                <x-vdbs.actions.button :href="route('coordinations.create')" icon="plus">Koordination anlegen</x-vdbs.actions.button>
            </x-slot:actions>
        @endif
    </x-vdbs.layout.page-header>

    @if ($coordinations->isEmpty())
        <x-vdbs.feedback.empty-state title="Noch keine Koordination" icon="users">
            <p>Legen Sie die Koordinationen an, bevor Sie Schulen zuordnen.</p>
            @if ($canManage)
                <x-slot:actions><x-vdbs.actions.button :href="route('coordinations.create')">Koordination anlegen</x-vdbs.actions.button></x-slot:actions>
            @endif
        </x-vdbs.feedback.empty-state>
    @else
        <x-vdbs.data.table caption="Koordinationen" :columns="[['key' => 'name', 'label' => 'Koordination'], ['key' => 'email', 'label' => 'E-Mail'], ['key' => 'members', 'label' => 'Mitglieder'], ['key' => 'schools', 'label' => 'Schulen'], ['key' => 'actions', 'label' => 'Aktionen']]">
            @foreach ($coordinations as $coordination)
                <tr>
                    <td><strong>{{ $coordination->name }}</strong></td>
                    <td>{{ $coordination->email }}</td>
                    <td>{{ $coordination->members->map(fn ($member) => $member->person?->fullName() ?: $member->email)->implode(', ') ?: 'Noch niemand' }}</td>
                    <td>{{ $coordination->partners_count }}</td>
                    <td>
                        @if ($canManage)
                            <x-vdbs.actions.button variant="text" size="s" :href="route('coordinations.edit', $coordination)">Bearbeiten</x-vdbs.actions.button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-vdbs.data.table>
    @endif
</x-layouts.app>
