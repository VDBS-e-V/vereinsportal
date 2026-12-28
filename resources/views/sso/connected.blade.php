<x-account.shell title="Verbundene Anwendungen" current="apps" lead="Systeme, bei denen Sie sich über das Portal angemeldet haben. Sie können jede Freigabe widerrufen.">
    @if ($apps === [])
        <x-vdbs.feedback.empty-state title="Keine verbundene Anwendung" icon="info"><p>Sie haben sich über das Portal noch bei keinem anderen System angemeldet.</p></x-vdbs.feedback.empty-state>
    @else
        <x-vdbs.data.table caption="Verbundene Anwendungen" :columns="[['key' => 'name', 'label' => 'Anwendung'], ['key' => 'scopes', 'label' => 'Freigegebene Daten'], ['key' => 'since', 'label' => 'Seit'], ['key' => 'act', 'label' => 'Aktion']]">
            @foreach ($apps as $app)
                <tr>
                    <td>{{ $app['name'] }}@if ($app['description'])<br><span class="vdbs-hint">{{ $app['description'] }}</span>@endif</td>
                    <td>{{ collect($app['scopes'] ?? [])->map(fn ($scope) => \App\Modules\Sso\Services\OidcClaims::SCOPES[$scope] ?? $scope)->implode('; ') ?: '–' }}</td>
                    <td>{{ $app['since']->format('d.m.Y') }}</td>
                    <td>
                        <x-vdbs.actions.button type="button" variant="secondary" icon="x" data-vdbs-dialog-open="revoke-{{ $app['id'] }}">Widerrufen</x-vdbs.actions.button>
                    </td>
                </tr>
            @endforeach
        </x-vdbs.data.table>

        @foreach ($apps as $app)
            <x-vdbs.overlays.confirm-dialog id="revoke-{{ $app['id'] }}" title="Freigabe widerrufen?" variant="danger" :action="route('account.apps.destroy', $app['id'])" method="delete" confirm-label="Widerrufen">
                <p>Die Anmeldung bei <strong>{{ $app['name'] }}</strong> über das Portal wird beendet. Sie können die Freigabe jederzeit erneut erteilen.</p>
            </x-vdbs.overlays.confirm-dialog>
        @endforeach
    @endif
</x-account.shell>
