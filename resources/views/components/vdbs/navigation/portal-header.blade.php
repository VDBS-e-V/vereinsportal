@props(['title' => null, 'safe' => false])

@php
    // Links aus Web Controll (Datenbank). Fehlerseiten (safe) lesen keine Datenbank und nehmen die Konfiguration als Rückfall.
    $systems = $safe
        ? collect(config('portal.systems'))->filter(fn (array $system): bool => filled($system['url']))->map(fn (array $system): array => ['label' => $system['label'], 'url' => $system['url']])
        : app(\App\Modules\WebControl\Services\WebContent::class)->headerLinks();
    $user = (! $safe && auth()->check()) ? auth()->user() : null;
    $routeName = $safe ? null : request()->route()?->getName();
    $visibleAreas = $user ? \App\Support\PortalNavigation::visibleAreas($user) : [];
    $currentArea = \App\Support\PortalNavigation::areaForRoute($routeName);
    // Ohne Anmeldung (und auf Fehlerseiten) stehen in Zeile 2 die öffentlichen Seiten des Bereichs Start.
    $navArea = $user === null ? \App\Support\PortalAreas::Start : $currentArea;
    // Die Übersicht (Startseite des Bereichs) ist über den Bereichstitel erreichbar und steht nicht noch einmal im Menü.
    // Menüs aus der Datenbank (Web Controll → Headers); auf Fehlerseiten (safe) aus dem Katalog, ohne Datenbankzugriff.
    $areaPages = $navArea ? array_values(array_filter(\App\Support\PortalNavigation::pages($navArea, $user, $routeName, $safe), fn (array $page): bool => $page['label'] !== 'Übersicht')) : [];
    $hasAreaMenu = count($visibleAreas) > 0 || $systems->isNotEmpty();
    $headerArea = ($user !== null || $currentArea === \App\Support\PortalAreas::Start) ? $currentArea : null;
    $headerTitle = ($user !== null || $currentArea === \App\Support\PortalAreas::Start ? $currentArea?->label() : null) ?? ($title ?? 'Start');
@endphp

{{--
    Kopfbereich (Paket "navigation"). Zeile 1: die Bereiche des Nutzers (App\Support\PortalNavigation) und die Systeme; Zeile 2: Name
    des aktuellen Bereichs und dessen Seiten. Der Bereich wechselt nur durch Klick in Zeile 1. Ab 1201 px zweizeilig (je Zeile Überlaufmenü mit drei Punkten); was nicht in eine Zeile passt oder über acht Einträge hinausgeht, wandert hinter einen Knopf mit drei Punkten (Überlaufmenü, JavaScript); bis 1200 px (Handy und Tablet) klappen Bereiche, Systeme und
    Aktionen hinter dem Bars-Knopf "Menü" (aria-expanded, Esc und Klick daneben schließen). Ohne JavaScript bleibt
    alles sichtbar und untereinander gestapelt.
    safe: true auf Fehlerseiten; liest weder Sitzung noch Datenbank und zeigt die Ansicht für Gäste.
--}}
<header class="vdbs-header" data-vdbs-header>
    <div class="vdbs-header__top">
        <div class="vdbs-container vdbs-header__top-inner">
            <a class="vdbs-header__logo" href="{{ url('/') }}" aria-label="VDBS Vereinsportal – Startseite">
                <img src="{{ asset('images/brand/vdbs-bildmarke-breit-weiss.png') }}" alt="VDBS e. V." height="40">
            </a>

            <button type="button" class="vdbs-header__menu-toggle vdbs-js-only" data-vdbs-menu-toggle aria-expanded="false" aria-controls="{{ $hasAreaMenu ? 'portal-menu-areas ' : '' }}portal-menu-actions" aria-label="Menü">
                <x-vdbs.icon class="vdbs-header__menu-icon-open" name="menu" :size="22" />
                <x-vdbs.icon class="vdbs-header__menu-icon-close" name="x" :size="22" />
            </button>

            @if ($hasAreaMenu)
                <nav id="portal-menu-areas" class="vdbs-header__menu-panel" aria-label="Bereiche und externe Systeme">
                    <ul class="vdbs-header__links vdbs-header__links--areas" data-vdbs-overflow>
                        @foreach ($visibleAreas as $topArea)
                            <li><a href="{{ \App\Support\PortalNavigation::home($topArea, $user) }}" @if ($topArea === $currentArea) aria-current="true" @endif>{{ $topArea->label() }}</a></li>
                        @endforeach
                        @foreach ($systems as $system)
                            <li><a href="{{ $system['url'] }}">{{ $system['label'] }}</a></li>
                        @endforeach
                        <li class="vdbs-main-nav__more" data-vdbs-more hidden>
                                <button type="button" class="vdbs-main-nav__more-toggle" aria-expanded="false" aria-haspopup="true" aria-label="Weitere Einträge" aria-controls="portal-more-areas"><x-vdbs.icon name="ellipsis" :size="22" /></button>
                                <ul class="vdbs-main-nav__more-list" id="portal-more-areas" data-vdbs-more-list hidden aria-label="Weitere Einträge"></ul>
                            </li>
                    </ul>
                </nav>
            @endif
        </div>
    </div>

    <div class="vdbs-container vdbs-header__main">
        @if ($headerArea)
            <a class="vdbs-header__brand" href="{{ \App\Support\PortalNavigation::home($headerArea) }}">
                <span class="vdbs-header__eyebrow">VDBS Portal</span>
                <span class="vdbs-header__title">{{ $headerTitle }}</span>
            </a>
        @else
            <div class="vdbs-header__brand">
                <p class="vdbs-header__eyebrow">VDBS Portal</p>
                <p class="vdbs-header__title">{{ $headerTitle }}</p>
            </div>
        @endif

        <div class="vdbs-header__actions vdbs-header__menu-panel" id="portal-menu-actions">
            @if (count($areaPages) > 0)
                <nav class="vdbs-main-nav" aria-label="Seiten im Bereich {{ $navArea->label() }}">
                    <ul class="vdbs-header__links vdbs-header__links--large" data-vdbs-overflow>
                        @foreach ($areaPages as $page)
                            <li @class(['vdbs-main-nav__item', 'vdbs-main-nav__item--has-submenu' => $page['children'] !== [], 'is-active' => $page['active']])>
                                <a href="{{ $page['href'] }}" @if ($page['children'] !== []) aria-haspopup="true" @endif @if ($page['current']) aria-current="page" @endif>{{ $page['label'] }}@if ($page['children'] !== [])<x-vdbs.icon class="vdbs-main-nav__chevron" name="chevron-down" :size="16" />@endif</a>
                                @if ($page['children'] !== [])
                                    <ul class="vdbs-main-nav__submenu" aria-label="{{ $page['label'] }}">
                                        {{-- Die Hauptseite ist über den Hauptlink erreichbar; im Untermenü steht kein zweiter Link dorthin. --}}
                                        @foreach ($page['children'] as $child)
                                            <li><a href="{{ $child['href'] }}" @if ($child['current']) aria-current="page" @endif>{{ $child['label'] }}</a></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                        <li class="vdbs-main-nav__more" data-vdbs-more hidden>
                                <button type="button" class="vdbs-main-nav__more-toggle" aria-expanded="false" aria-haspopup="true" aria-label="Weitere Einträge" aria-controls="portal-more-pages"><x-vdbs.icon name="ellipsis" :size="22" /></button>
                                <ul class="vdbs-main-nav__more-list" id="portal-more-pages" data-vdbs-more-list hidden aria-label="Weitere Einträge"></ul>
                            </li>
                    </ul>
                </nav>
            @endif

            @if ($user)
                @php $displayName = $user->person?->fullName() ?: $user->email; @endphp
                <x-vdbs.navigation.dropdown variant="plain" align="end" :label="$displayName">
                    <x-slot:trigger>
                        <x-vdbs.data.avatar :name="$displayName" :src="$user->avatarUrl()" size="s" aria-hidden="true" />
                        <span class="vdbs-header__user-name">{{ $displayName }}</span>
                    </x-slot:trigger>

                    <div class="vdbs-dropdown__profile">
                        <x-vdbs.data.avatar :name="$displayName" :src="$user->avatarUrl()" size="m" aria-hidden="true" />
                        <div class="vdbs-dropdown__profile-text">
                            <p class="vdbs-dropdown__profile-name">{{ $displayName }}</p>
                            <p class="vdbs-dropdown__profile-email">{{ $user->email }}</p>
                        </div>
                    </div>
                    <hr>

                    @unless ($user->can('school.area'))
                        <x-vdbs.navigation.dropdown-item :href="route('account.profile')" icon="user" :current="request()->routeIs('account.profile*')">Mein Profil</x-vdbs.navigation.dropdown-item>
                    @endunless
                    <x-vdbs.navigation.dropdown-item :href="route('account.home')" icon="settings" :current="request()->routeIs('account.*') && ! request()->routeIs('account.profile*')">Mein Konto</x-vdbs.navigation.dropdown-item>
                    <x-vdbs.navigation.dropdown-item :href="route('account.security.index')" icon="shield" :current="request()->routeIs('account.security.*')">Sicherheit</x-vdbs.navigation.dropdown-item>
                    <x-vdbs.navigation.dropdown-item :href="route('account.appearance')" icon="sun" :current="request()->routeIs('account.appearance')">Darstellung</x-vdbs.navigation.dropdown-item>
                    @can('design.view')
                        <x-vdbs.navigation.dropdown-item :href="route('design-library.index')" icon="layout-dashboard" :current="request()->routeIs('design-library.*')">Design-Bibliothek</x-vdbs.navigation.dropdown-item>
                    @endcan
                    <hr>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-vdbs.navigation.dropdown-item type="submit" icon="log-out">Abmelden</x-vdbs.navigation.dropdown-item>
                    </form>
                </x-vdbs.navigation.dropdown>
            @elseif ($routeName !== 'login')
                <x-vdbs.actions.button :href="route('login')" icon="log-in">Login</x-vdbs.actions.button>
            @endif
        </div>
    </div>
</header>
