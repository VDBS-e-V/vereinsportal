@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Koordination'], ['label' => 'Qualifikationen']];
@endphp

<x-layouts.app title="Qualifikationen" width="medium">
    <x-vdbs.layout.page-header title="Qualifikationen" lead="Zentrale Qualifikationsliste der Teamenden. Qualifikationen sind weder Rollen noch Inhaltsrechte; zugewiesen werden sie im Profil der jeweiligen Person unter Teamende." :breadcrumb="$crumbs" />

    <x-vdbs.forms.error-summary />

    @if ($qualifications->isEmpty())
        <x-vdbs.feedback.empty-state title="Noch keine Qualifikation" icon="star">
            <p>Legen Sie unten die erste Qualifikation an.</p>
        </x-vdbs.feedback.empty-state>
    @else
        <x-vdbs.data.table caption="Qualifikationen" :columns="[['key' => 'name', 'label' => 'Name'], ['key' => 'description', 'label' => 'Beschreibung'], ['key' => 'count', 'label' => 'Zugewiesen'], ['key' => 'status', 'label' => 'Status'], ['key' => 'action', 'label' => 'Aktion']]">
            @foreach ($qualifications as $qualification)
                <tr>
                    <td>{{ $qualification->name }}</td>
                    <td>{{ $qualification->description }}</td>
                    <td>{{ $qualification->assignments_count }}</td>
                    <td>
                        @if ($qualification->active)
                            <x-vdbs.data.badge tone="success">Aktiv</x-vdbs.data.badge>
                        @else
                            <x-vdbs.data.badge tone="neutral">Deaktiviert</x-vdbs.data.badge>
                        @endif
                    </td>
                    <td>
                        @if ($canManage)
                            <x-vdbs.actions.button variant="secondary" size="s" icon="pencil" data-vdbs-dialog-open="edit-qualification-{{ $qualification->id }}">Bearbeiten</x-vdbs.actions.button>
                            @if ($qualification->active)
                                <form method="post" action="{{ route('qualifications.deactivate', $qualification) }}" style="display:inline">@csrf<x-vdbs.actions.button type="submit" variant="danger-text" size="s">Deaktivieren</x-vdbs.actions.button></form>
                            @else
                                <form method="post" action="{{ route('qualifications.reactivate', $qualification) }}" style="display:inline">@csrf<x-vdbs.actions.button type="submit" variant="secondary" size="s">Reaktivieren</x-vdbs.actions.button></form>
                            @endif
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-vdbs.data.table>

        @if ($canManage)
            @foreach ($qualifications as $qualification)
                <x-vdbs.overlays.modal id="edit-qualification-{{ $qualification->id }}" title="Qualifikation bearbeiten">
                    <x-vdbs.forms.form :action="route('qualifications.update', $qualification)" method="put" :summary="false">
                        <x-vdbs.forms.input name="name" label="Name" :required="true" :value="$qualification->name" />
                        <x-vdbs.forms.textarea name="description" label="Beschreibung" :optional="true" :rows="3" :value="$qualification->description" />
                        <x-slot:actions><x-vdbs.actions.button type="submit" icon="save">Speichern</x-vdbs.actions.button></x-slot:actions>
                    </x-vdbs.forms.form>
                </x-vdbs.overlays.modal>
            @endforeach
        @endif
    @endif

    @if ($canManage)
        <h2 style="margin-top:var(--space-8);font-size:var(--font-size-h3)">Qualifikation anlegen</h2>
        <x-vdbs.forms.form :action="route('qualifications.store')" :summary="false">
            <x-vdbs.forms.input name="name" label="Name" :required="true" />
            <x-vdbs.forms.textarea name="description" label="Beschreibung" :optional="true" :rows="3" />
            <x-slot:actions><x-vdbs.actions.button type="submit" icon="plus">Qualifikation anlegen</x-vdbs.actions.button></x-slot:actions>
        </x-vdbs.forms.form>
    @endif
</x-layouts.app>
