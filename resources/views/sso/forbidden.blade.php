<x-layouts.app title="Anmeldung nicht möglich" width="narrow">
    <x-vdbs.layout.page-header title="Für diese Anwendung nicht freigegeben" lead="{{ $name ? 'dein Konto darf sich bei „'.$name.'“ nicht anmelden.' : 'dein Konto darf sich hier nicht anmelden.' }}" />
    <p>Wenn du Zugang brauchen, wenden dich an die Geschäftsstelle des Vereins.</p>
</x-layouts.app>
