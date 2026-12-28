@php
    $editing = $coordination !== null;
    $heading = $editing ? 'Koordination bearbeiten' : 'Koordination anlegen';
    $crumbs = array_values(array_filter([
        ['label' => 'Start', 'href' => route('home')],
        ['label' => 'Geschäftsstelle', 'href' => route('office.home')],
        ['label' => 'Koordinationen', 'href' => route('coordinations.index')],
        ['label' => $editing ? $coordination->name : 'Anlegen'],
    ]));
@endphp

<x-layouts.app :title="$heading" width="medium">
    <x-vdbs.layout.page-header :title="$heading" :breadcrumb="$crumbs" />

    <x-vdbs.forms.form :action="$editing ? route('coordinations.update', $coordination) : route('coordinations.store')" :method="$editing ? 'put' : 'post'">
        <x-vdbs.forms.form-section title="Koordination">
            <x-vdbs.forms.input name="name" label="Name" :required="true" maxlength="120" :value="$values['name'] ?? null" hint="z. B. Koordination Nord" />
            <x-vdbs.forms.input name="email" type="email" label="E-Mail-Adresse der Koordination" :required="true" maxlength="190" :value="$values['email'] ?? null" hint="Gemeinsames Postfach des Teams. Hierhin gehen die Nachrichten zu den Seminaren der Schulen dieser Koordination." />
            <x-vdbs.forms.checkbox-group name="members" legend="Mitglieder" :options="$memberOptions" :value="$values['members'] ?? []" :optional="true" hint="Nur Konten mit der Rolle Koordination. Sie sehen die Seminare der Schulen dieser Koordination." />
        </x-vdbs.forms.form-section>

        @if ($editing)
            <x-vdbs.forms.form-section title="Zugeordnete Schulen">
                @if ($schools->isEmpty())
                    <p>Noch keine Schule zugeordnet. Die Zuordnung nehmen Sie beim Bearbeiten der Schule vor.</p>
                @else
                    <ul>
                        @foreach ($schools as $school)
                            <li><a href="{{ route('partners.show', $school) }}">{{ $school->name }}</a>@if ($school->city), {{ $school->city }}@endif</li>
                        @endforeach
                    </ul>
                @endif
            </x-vdbs.forms.form-section>
        @endif

        <x-slot:actions>
            <x-vdbs.actions.button type="submit" icon="save">{{ $editing ? 'Speichern' : 'Koordination anlegen' }}</x-vdbs.actions.button>
            <x-vdbs.actions.button variant="text" :href="route('coordinations.index')">Abbrechen</x-vdbs.actions.button>
        </x-slot:actions>
    </x-vdbs.forms.form>
</x-layouts.app>
