{{-- Gemeinsamer Editor für Menüs (Headers je Bereich, Footer). Variablen: title, heading, lead, crumbs, action, back, rows, targets. --}}
@php
    $blank = ['id' => null, 'depth' => 0, 'label' => '', 'target' => '', 'url' => '', 'group' => false, 'active' => true];
@endphp

<x-layouts.app :title="$title" width="wide">
    <x-vdbs.layout.page-header :title="$heading" :lead="$lead" :breadcrumb="$crumbs" />

    @if (session('success'))
        <p class="vdbs-menu-editor__notice" role="status">{{ session('success') }}</p>
    @endif

    <form method="post" action="{{ $action }}" data-menu-editor>
        @csrf
        @method('PUT')
        <input type="hidden" name="items" value="" data-menu-items>

        <p class="vdbs-js-only" aria-live="polite" data-menu-status></p>

        @if ($rows === [])
            <p class="vdbs-menu-editor__empty" data-menu-empty>Noch keine Einträge.</p>
        @endif

        <ol class="vdbs-menu-editor__list" data-menu-list aria-label="Einträge: {{ $heading }}">
            @foreach ($rows as $row)
                @include('web-control.headers._row', ['row' => $row])
            @endforeach
        </ol>

        <template data-menu-template>
            @include('web-control.headers._row', ['row' => $blank])
        </template>

        <div class="vdbs-menu-editor__footer">
            <x-vdbs.actions.button variant="secondary" icon="plus" type="button" data-menu-add>Eintrag hinzufügen</x-vdbs.actions.button>
            <x-vdbs.actions.button type="submit" icon="save">Speichern</x-vdbs.actions.button>
            <x-vdbs.actions.button variant="text" :href="$back['href']">{{ $back['label'] }}</x-vdbs.actions.button>
        </div>
    </form>
</x-layouts.app>
