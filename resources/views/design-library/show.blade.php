<x-layouts.app :title="$entry['title']" :width="$entry['width']">
    @if ($entry['width'] === 'full')
        <x-vdbs.layout.container>
            @include('design-library._header')
        </x-vdbs.layout.container>
    @else
        @include('design-library._header')
    @endif

    @php $docSlug = \App\Modules\DesignLibrary\Support\Registry::docSlugFor($entry['slug']); @endphp
    @if ($docSlug)
        <p><a href="{{ route('design-library.show', $docSlug) }}">Ausführliche Erklärung</a></p>
    @endif

    @include($entry['view'])
</x-layouts.app>
