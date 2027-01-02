<x-layouts.app title="E-Mail bestätigt" width="narrow">
    <x-vdbs.layout.page-header title="E-Mail-Adresse bestätigt" />

    <x-vdbs.feedback.alert variant="success" title="dein Konto ist aktiv">
        Sie können sich jetzt mit deiner E-Mail-Adresse und deinem Passwort anmelden. Sobald der Vorstand deinen Antrag bestätigt hat, erhalten Sie Zugang zum Mitgliederbereich.
    </x-vdbs.feedback.alert>

    <p style="margin-top:var(--space-6)"><x-vdbs.actions.button :href="route('login')" icon="log-in">Zur Anmeldung</x-vdbs.actions.button></p>
</x-layouts.app>
