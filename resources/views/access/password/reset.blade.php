@php
    $image = config('portal.login_image');
    $pageTitle = $invitation ? 'Einladung annehmen' : 'Neues Passwort';
@endphp

@if ($image)
    <x-layouts.app :title="$pageTitle" width="wide">
        <x-vdbs.layout.aside-layout variant="image" size="half" main-width="narrow">
            @include('access.password._reset-form')

            <x-slot:aside>
                <x-vdbs.media.image :src="$image['src']" :alt="$image['alt'] ?? ''" :credit="$image['credit'] ?? null" credit-placement="edge" loading="eager" />
            </x-slot:aside>
        </x-vdbs.layout.aside-layout>
    </x-layouts.app>
@else
    <x-layouts.app :title="$pageTitle" width="narrow">
        @include('access.password._reset-form')
    </x-layouts.app>
@endif
