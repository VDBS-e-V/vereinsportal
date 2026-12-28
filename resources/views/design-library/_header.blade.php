<x-vdbs.layout.page-header
    :title="$entry['title']"
    :lead="$entry['description']"
    :breadcrumb="[
        ['label' => 'Design-Bibliothek', 'href' => route('design-library.index')],
        ['label' => $entry['category']->label()],
        ['label' => $entry['title']],
    ]"
>
    <x-slot:meta>
        <x-vdbs.data.badge :tone="$entry['status']->badgeTone()">{{ $entry['status']->label() }}</x-vdbs.data.badge>
        <x-vdbs.data.badge>{{ $entry['category']->label() }}</x-vdbs.data.badge>
        <span style="color:var(--text-muted)">Styleguide {{ $entry['styleguide'] }}</span>
    </x-slot:meta>
</x-vdbs.layout.page-header>
