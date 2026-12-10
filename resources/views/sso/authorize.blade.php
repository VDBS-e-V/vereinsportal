@php
    $setting = app(\App\Modules\Sso\Services\OAuthClients::class)->settings($client);
    $labels = \App\Modules\Sso\Services\OidcClaims::SCOPES;
    $person = $user->person?->fullName();
    $scopeIds = collect($scopes)->pluck('id')->all();
    $rows = \App\Modules\Sso\Support\ConsentData::rows(app(\App\Modules\Sso\Services\OidcClaims::class)->forUser($user, $scopeIds));
    $org = config('portal.letter.footer', []);
    $wants = collect($scopes)->map(fn ($scope) => $labels[$scope->id] ?? $scope->description ?? $scope->id)->values();
@endphp
<x-layouts.app title="Anmeldung bei {{ $client->name }}" width="narrow">
    <x-vdbs.layout.page-header title="{{ $client->name }} möchte sich über das Portal anmelden" lead="Sie sind als {{ $person ?: $user->email }} angemeldet." />

    @if (filled($setting->logo_path))
        <p><img src="{{ route('oidc.logo', $client->getKey()) }}" alt="Logo von {{ $client->name }}" height="48"></p>
    @endif
    <p><strong>{{ $client->name }}</strong> möchte:</p>
    <ul>
        @foreach ($wants as $text)
            <li>{{ $text }}</li>
        @endforeach
    </ul>
    @if (filled($setting->description))<p>{{ $setting->description }}</p>@endif
    @if (filled($setting->purpose))<p><strong>Zweck der Datenverarbeitung:</strong> {{ $setting->purpose }}</p>@endif
    @if (filled($setting->privacy_url))<p><a href="{{ $setting->privacy_url }}">Datenschutzinformationen des Systems</a></p>@endif
    @if (filled($setting->contact))<p><strong>Ansprechperson:</strong> {{ $setting->contact }}</p>@endif
    <h2>Beabsichtigte Datenübertragung</h2>
    <p>Die Vorschau zeigt die aktuell verfügbaren Angaben. Bei späteren Abrufen können sich diese entsprechend Ihrem Konto und Ihren Freigaben ändern.</p>
    <dl>
        @foreach ($rows as $row)
            <dt><strong>{{ $row['label'] }}</strong></dt>
            <dd>{{ $row['value'] }} @if ($row['note'])<span class="vdbs-hint">{{ $row['note'] }}</span>@endif</dd>
        @endforeach
    </dl>
    @if (in_array('qualifications.catalog.read', $scopeIds, true))
        <p>Der Dienst beantragt außerdem Zugriff auf den Qualifikationskatalog. Dieser Zugriff erfordert zusätzlich eine aktuell berechtigte Verwaltungsrolle.</p>
    @endif
    <details>
        <summary>Verantwortliche Stelle und Datenschutz</summary>
        <p>{{ $org['organization'] ?? 'VDBS e. V.' }}<br>
            @foreach ($org['address_lines'] ?? [] as $line)
                {{ $line }}<br>
            @endforeach
            {{ implode(', ', $org['contact_lines'] ?? []) }}
        </p>
        <p><a href="{{ config('portal.legal.privacy_url') }}">Datenschutzerklärung des Vereinsportals</a></p>
        <p>Informationen zur Verarbeitung durch das angebundene System erhalten Sie beim jeweiligen Dienst.</p>
    </details>
    <details>
        <summary>Speicherdauer und Widerruf</summary>
        <p>Das Portal speichert Ihre ausdrücklich erteilte Freigabe mit Dienst, Berechtigungsbereichen und Zeitpunkt bis zum Widerruf oder zur Löschung Ihres Kontos beziehungsweise der Anbindung. Zugriffstokens gelten regulär eine Stunde, Erneuerungstokens bis zu 30 Tage.</p>
        <p>Unter „Verbundene Anwendungen“ können Sie die Freigabe widerrufen. Der Widerruf entzieht dem Dienst den weiteren Zugriff über diese Freigabe; bereits beim Dienst gespeicherte Daten werden dadurch nicht automatisch gelöscht.</p>
    </details>
    <p class="vdbs-hint">Ihr Passwort sieht {{ $client->name }} nie. Sie können die Freigabe jederzeit in Ihrem Konto unter „Verbundene Anwendungen“ widerrufen.</p>

    <div style="display:flex;gap:var(--space-3);margin-top:var(--space-5)">
        <form method="post" action="{{ url('/oauth/authorize') }}">@csrf
            <input type="hidden" name="state" value="{{ $request->input('state') }}">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <x-vdbs.actions.button type="submit" icon="check">Erlauben</x-vdbs.actions.button>
        </form>
        <form method="post" action="{{ url('/oauth/authorize') }}">@csrf @method('DELETE')
            <input type="hidden" name="state" value="{{ $request->input('state') }}">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <x-vdbs.actions.button type="submit" variant="secondary" icon="x">Ablehnen</x-vdbs.actions.button>
        </form>
    </div>
</x-layouts.app>
