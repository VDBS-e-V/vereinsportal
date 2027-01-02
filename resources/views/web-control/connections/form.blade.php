@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Admins', 'href' => route('admins.home')], ['label' => 'Web Controll', 'href' => route('web-control.headers.index')], ['label' => 'Bereiche', 'href' => route('web-control.areas.index')], ['label' => $title]];
@endphp

<x-layouts.app :title="$title" width="medium">
    <x-vdbs.layout.page-header :title="$title" :breadcrumb="$crumbs" />

    <x-vdbs.forms.form :action="$action" :method="$method">
        <x-vdbs.forms.input name="label" label="Bezeichnung" :required="true" maxlength="120" :value="$link->label" />
        <x-vdbs.forms.input name="url" label="Adresse" :required="true" maxlength="500" :value="$link->url" hint="Vollständige Adresse (https://…) des externen Systems." />
        <x-vdbs.forms.input name="position" type="number" label="Position" :value="$link->position" hint="Kleinere Zahlen stehen weiter links, nach den Bereichen." />
        <x-vdbs.forms.checkbox name="active" label="Im Portal anzeigen" :checked="$link->active" />

        <x-slot:actions>
            <x-vdbs.actions.button type="submit" icon="save">Speichern</x-vdbs.actions.button>
            <x-vdbs.actions.button variant="text" :href="route('web-control.areas.index')">Zurück zu Bereiche</x-vdbs.actions.button>
        </x-slot:actions>
    </x-vdbs.forms.form>
</x-layouts.app>
