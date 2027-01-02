<x-layouts.app title="Bewerbung nicht möglich" width="narrow">
    <x-vdbs.layout.page-header title="Dieser Link gilt nicht mehr" :breadcrumb="[['label' => 'Start', 'href' => route('home')], ['label' => 'Bewerbung']]" />
    <p>Wenn dich weiter als Teamende:r engagieren möchten, melde dich bei der Koordination des Verbands. Auf der <a href="{{ route('portal.contact') }}">Kontaktseite</a> finde die Ansprechpersonen.</p>
</x-layouts.app>
