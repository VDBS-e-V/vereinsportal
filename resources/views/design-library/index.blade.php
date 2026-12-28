@php
    $tones = ['open' => 'neutral', 'in-progress' => 'warning', 'done' => 'success'];
    $totalComponents = collect($packages)->sum(fn ($package) => count($package['components']));
    $doneComponents = collect($packages)->sum(fn ($package) => collect($package['components'])->where('redesign', 'done')->count());
@endphp

<x-layouts.app title="Design-Bibliothek" width="wide">
    <x-vdbs.layout.page-header
        title="Design-Bibliothek"
        lead="Tokens, Komponenten, Marken-Bausteine, Muster und Richtlinien des VDBS-Vereinsportals nach dem VDBS-Web-Styleguide."
        :breadcrumb="[['label' => 'Design-Bibliothek']]"
    >
        <x-slot:actions>
            <x-vdbs.actions.button variant="secondary" :href="route('design-library.anleitung')" icon="book-open">Anleitung</x-vdbs.actions.button>
        </x-slot:actions>
    </x-vdbs.layout.page-header>

    @foreach ($categories as $category)
        <section aria-labelledby="cat-{{ $category->value }}">
            <h2 id="cat-{{ $category->value }}">{{ $category->label() }}</h2>
            <x-vdbs.layout.grid :columns="3" align="start" style="margin-bottom:var(--space-6)">
                @foreach ($grouped->get($category->value, collect()) as $entry)
                    <x-vdbs.cards.card :title="$entry['title']">
                        <p><x-vdbs.data.badge :tone="$entry['status']->badgeTone()">{{ $entry['status']->label() }}</x-vdbs.data.badge></p>
                        <p>{{ $entry['description'] }}</p>

                        <x-slot:actions>
                            <x-vdbs.actions.button variant="text" :href="route('design-library.show', $entry['slug'])" icon="arrow-right" icon-position="end">Ansehen<span class="vdbs-sr-only">: {{ $entry['title'] }}</span></x-vdbs.actions.button>
                        </x-slot:actions>
                    </x-vdbs.cards.card>
                @endforeach
            </x-vdbs.layout.grid>
        </section>
    @endforeach

    <section aria-labelledby="pakete-heading" style="margin-top:var(--space-8)">
        <h2 id="pakete-heading">Pakete und Stand der Umgestaltung</h2>
        <p>Alle Pakete des Designsystems mit ihren Komponenten, Dateien und dem Stand der gemeinsamen Umgestaltung. Fortschritt: <strong>{{ $doneComponents }} von {{ $totalComponents }}</strong> Komponenten fertig. Stand setzen: <code>php artisan design:status &lt;paket&gt; --set=&lt;komponente&gt;:in-progress</code> (open, in-progress, done).</p>

        <x-vdbs.disclosure.accordion>
            @foreach ($packages as $key => $package)
                <x-vdbs.disclosure.accordion-item :title="$package['title'].' ('.$key.')'" :level="3">
                    <p>{{ $package['description'] }}</p>

                    <x-vdbs.data.table :caption="'Komponenten des Pakets '.$package['title']" :columns="[['key' => 'c', 'label' => 'Komponente'], ['key' => 's', 'label' => 'Stand'], ['key' => 'e', 'label' => 'Beispielseiten'], ['key' => 'f', 'label' => 'Dateien']]">
                        @foreach ($package['components'] as $component)
                            @php $state = $component['redesign'] ?? 'open'; @endphp
                            <tr>
                                <td><code>&lt;x-vdbs.{{ $key === 'foundation' && $component['name'] === 'icon' ? 'icon' : $key.'.'.$component['name'] }}&gt;</code></td>
                                <td><x-vdbs.data.badge :tone="$tones[$state] ?? 'neutral'">{{ $states[$state] ?? $state }}</x-vdbs.data.badge></td>
                                <td>
                                    @php $slugs = ($component['adopted'] ?? false) ? ($component['entries'] ?? []) : [$key.'-'.$component['name']]; @endphp
                                    @forelse ($slugs as $slug)
                                        <a href="{{ route('design-library.show', $slug) }}">{{ $slug }}</a>@if (! $loop->last), @endif
                                    @empty
                                        –
                                    @endforelse
                                </td>
                                <td>
                                    <small>{{ $component['blade'] ?? 'resources/views/components/vdbs/'.$key.'/'.$component['name'].'.blade.php' }}<br>
                                    @if (($component['css'] ?? null) !== null && $component['css'] !== []){{ implode(', ', $component['css']) }}@elseif (! ($component['adopted'] ?? false)){{ $component['name'] }}.css @endif</small>
                                </td>
                            </tr>
                        @endforeach
                    </x-vdbs.data.table>

                    @if (! empty($package['shared_css']))
                        <p><small>Gemeinsame CSS-Dateien des Pakets: {{ implode(', ', $package['shared_css']) }}</small></p>
                    @endif
                </x-vdbs.disclosure.accordion-item>
            @endforeach
        </x-vdbs.disclosure.accordion>
    </section>
</x-layouts.app>
