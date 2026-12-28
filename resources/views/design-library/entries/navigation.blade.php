<p>Paket <strong>Navigation</strong> · <code>&lt;x-vdbs.navigation.nav-main&gt;</code>, <code>&lt;x-vdbs.navigation.breadcrumb&gt;</code></p>

<h2>Hauptnavigation</h2>
<div class="vdbs-library-demo">
    <x-vdbs.navigation.nav-main :items="[
        ['label' => 'Start', 'href' => '#', 'icon' => 'house', 'current' => true],
        ['label' => 'Konto', 'href' => '#', 'icon' => 'user'],
        ['label' => 'Vorstand', 'href' => '#', 'icon' => 'landmark'],
    ]" />
</div>

<h2>Breadcrumb</h2>
<div class="vdbs-library-demo">
    <x-vdbs.navigation.breadcrumb :items="[['label' => 'Start', 'href' => '#'], ['label' => 'Konto', 'href' => '#'], ['label' => 'Profil']]" />
</div>
