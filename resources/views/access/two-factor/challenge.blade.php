@php
    $titles = ['totp' => 'Code aus der Authenticator-App', 'email' => 'Code aus der E-Mail', 'recovery' => 'Wiederherstellungscode'];
    $others = collect([
        'totp' => $hasTotp && $method !== 'totp' ? ['Authenticator-App verwenden', route('two-factor.challenge', ['method' => 'totp'])] : null,
        'email' => $hasEmail && $method !== 'email' ? ['Code per E-Mail erhalten', route('two-factor.challenge', ['method' => 'email'])] : null,
        'recovery' => $method !== 'recovery' ? ['Wiederherstellungscode verwenden', route('two-factor.challenge', ['method' => 'recovery'])] : null,
    ])->filter();

    $image = config('portal.login_image');
@endphp

@if ($image)
    <x-layouts.app title="Zwei-Faktor-Anmeldung" width="wide">
        <x-vdbs.layout.aside-layout variant="image" size="half" main-width="narrow">
            @include('access.two-factor._challenge-form')

            <x-slot:aside>
                <x-vdbs.media.image :src="$image['src']" :alt="$image['alt'] ?? ''" :credit="$image['credit'] ?? null" credit-placement="edge" loading="eager" />
            </x-slot:aside>
        </x-vdbs.layout.aside-layout>
    </x-layouts.app>
@else
    <x-layouts.app title="Zwei-Faktor-Anmeldung" width="narrow">
        @include('access.two-factor._challenge-form')
    </x-layouts.app>
@endif
