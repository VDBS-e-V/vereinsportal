@php($crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Admins'], ['label' => 'Anbindungen', 'href' => route('admin.oauth.index')], ['label' => $client->name]])
<x-layouts.app :title="$client->name" width="medium">
    <x-vdbs.layout.page-header :title="$client->name" :lead="$setting->description" :breadcrumb="$crumbs">
        <x-slot:actions><x-vdbs.actions.button variant="secondary" :href="route('admin.oauth.edit', $client->getKey())" icon="pencil">Bearbeiten</x-vdbs.actions.button></x-slot:actions>
    </x-vdbs.layout.page-header>

    @if (filled($setting->logo_path) && ! $client->revoked)
        <p><img src="{{ route('oidc.logo', $client->getKey()) }}" alt="Logo von {{ $client->name }}" height="48"></p>
    @endif

    @if ($secret)
        <x-vdbs.feedback.alert variant="warning" title="Geheimnis jetzt kopieren">
            <p>Das Geheimnis wird nur jetzt angezeigt. Danach ist nur noch ein Hash gespeichert.</p>
            <p><strong>Geheimnis:</strong> <code id="oauth-secret" style="word-break:break-all">{{ $secret }}</code></p>
        </x-vdbs.feedback.alert>
    @endif

    <x-vdbs.data.detail-list layout="inline">
        <x-vdbs.data.detail-item label="Client-ID"><code style="word-break:break-all">{{ $client->getKey() }}</code></x-vdbs.data.detail-item>
        <x-vdbs.data.detail-item label="Art">{{ $client->confidential() ? 'vertraulich' : 'öffentlich' }}</x-vdbs.data.detail-item>
        <x-vdbs.data.detail-item label="Stand">{{ $client->revoked ? 'gesperrt' : 'aktiv' }}</x-vdbs.data.detail-item>
        <x-vdbs.data.detail-item label="Umleitungsadressen">{{ implode(', ', $client->redirect_uris) }}</x-vdbs.data.detail-item>
        <x-vdbs.data.detail-item label="Erlaubte Rollen">{{ collect($setting->allowed_roles ?? [])->map(fn ($key) => $roleOptions[$key] ?? $key)->implode(', ') ?: 'alle' }}</x-vdbs.data.detail-item>
        <x-vdbs.data.detail-item label="Externe Abmelde-Adresse">{{ $setting->frontchannel_logout_uri ?: '–' }}</x-vdbs.data.detail-item>
        <x-vdbs.data.detail-item label="Zustimmungsseite">{{ $setting->show_consent ? 'ja' : 'nein' }}</x-vdbs.data.detail-item>
        <x-vdbs.data.detail-item label="Datenverarbeitungszweck">{{ $setting->purpose ?: '–' }}</x-vdbs.data.detail-item>
        <x-vdbs.data.detail-item label="Datenschutzinformationen">{{ $setting->privacy_url ?: '–' }}</x-vdbs.data.detail-item>
        <x-vdbs.data.detail-item label="Ansprechperson">{{ $setting->contact ?: '–' }}</x-vdbs.data.detail-item>
    </x-vdbs.data.detail-list>

    <h2 style="margin-top:var(--space-8)">Anbindung pflegen</h2>

    <x-vdbs.layout.panel>
        @if ($client->confidential())
            <x-vdbs.forms.form-section title="Geheimnis erneuern" description="Das bisherige Geheimnis wird danach ungültig.">
                <form method="post" action="{{ route('admin.oauth.secret', $client->getKey()) }}">
                    @csrf
                    <x-vdbs.forms.password name="password" label="dein Passwort" :required="true" autocomplete="current-password" id="pw-secret" />
                    <x-vdbs.actions.button type="submit" variant="secondary" icon="refresh-cw">Geheimnis erneuern</x-vdbs.actions.button>
                </form>
            </x-vdbs.forms.form-section>
        @endif

        <x-vdbs.forms.form-section title="Sperren" description="Beendet alle Anmeldungen über diese Anbindung, ohne sie zu löschen.">
            <form method="post" action="{{ route('admin.oauth.block', $client->getKey()) }}">
                @csrf
                <input type="hidden" name="action" value="{{ $client->revoked ? 'unblock' : 'block' }}">
                <x-vdbs.actions.button type="submit" variant="secondary">{{ $client->revoked ? 'Wieder freigeben' : 'Sperren (beendet alle Anmeldungen)' }}</x-vdbs.actions.button>
            </form>
        </x-vdbs.forms.form-section>
    </x-vdbs.layout.panel>

    <x-vdbs.feedback.danger-zone title="Anbindung löschen" description="Die Anbindung wird endgültig gelöscht, bestehende Anmeldungen über diesen Dienst enden sofort." style="margin-top:var(--space-6)">
        <x-vdbs.actions.button variant="danger" icon="trash-2" data-vdbs-dialog-open="delete-oauth-client">Anbindung löschen</x-vdbs.actions.button>
    </x-vdbs.feedback.danger-zone>

    <x-vdbs.overlays.confirm-dialog id="delete-oauth-client" title="Anbindung endgültig löschen?" variant="danger" :action="route('admin.oauth.destroy', $client->getKey())" method="delete" confirm-label="Löschen">
        <p>Die Anbindung „{{ $client->name }}“ wird endgültig gelöscht. Diese Aktion kann nicht rückgängig gemacht werden.</p>
        <x-slot:fields>
            <x-vdbs.forms.password id="pw-delete" name="password" label="dein Passwort zum Löschen" :required="true" autocomplete="current-password" />
        </x-slot:fields>
    </x-vdbs.overlays.confirm-dialog>
</x-layouts.app>
