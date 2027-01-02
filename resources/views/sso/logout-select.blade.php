<x-account.shell title="Abmelden" current="apps">
    <form method="post" action="{{ route('account.apps.logout.store') }}">
        @csrf
        <input type="hidden" name="client_id" value="{{ $initiating['id'] }}">
        @if ($postLogoutRedirectUri !== '')
            <input type="hidden" name="post_logout_redirect_uri" value="{{ $postLogoutRedirectUri }}">
        @endif

        <x-vdbs.feedback.alert variant="info">
            <p>du meldest sich gerade bei <strong>{{ $initiating['name'] }}</strong> ab.</p>
        </x-vdbs.feedback.alert>

        @if ($others !== [])
            <x-vdbs.forms.checkbox-group name="additional_client_ids" legend="Außerdem abmelden bei" :options="collect($others)->pluck('name', 'id')->all()" />
        @endif

        <x-vdbs.forms.checkbox name="end_portal_session" value="1" label="Auch die Anmeldung im Vereinsportal selbst beenden" hint="Ohne diese Auswahl bleiben Sie im Portal angemeldet." />

        <x-vdbs.actions.button type="submit" variant="primary" icon="log-out">Abmelden</x-vdbs.actions.button>
    </form>
</x-account.shell>
