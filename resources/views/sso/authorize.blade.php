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
    <x-vdbs.layout.page-header title="{{ $client->name }} möchte sich über das Portal anmelden" lead="Angemeldet als {{ $person ?: $user->email }}. Prüfen Sie unten, was angefragt wird, und entscheide dann.">
        <x-slot:meta><x-vdbs.data.avatar :name="$person ?: $user->email" size="s" /></x-slot:meta>
    </x-vdbs.layout.page-header>

    <x-vdbs.cards.card variant="info">
        <div style="display:flex;align-items:center;gap:var(--space-3);margin-bottom:var(--space-4)">
            @if (filled($setting->logo_path))
                <img src="{{ route('oidc.logo', $client->getKey()) }}" alt="Logo von {{ $client->name }}" height="40">
            @else
                <x-vdbs.icon name="shield" :size="32" />
            @endif
            <strong style="font-size:var(--font-size-h3)">{{ $client->name }}</strong>
        </div>

        <p style="margin-bottom:var(--space-2)"><strong>{{ $client->name }}</strong> möchte:</p>
        <ul style="display:flex;flex-direction:column;gap:var(--space-2);margin:0 0 var(--space-4);padding:0;list-style:none">
            @foreach ($wants as $text)
                <li style="display:flex;align-items:center;gap:var(--space-2)">
                    <x-vdbs.icon name="check" :size="18" />
                    <span>{{ $text }}</span>
                </li>
            @endforeach
        </ul>

        @if (filled($setting->description) || filled($setting->purpose) || filled($setting->privacy_url) || filled($setting->contact))
            <x-vdbs.data.detail-list layout="inline">
                @if (filled($setting->description))
                    <x-vdbs.data.detail-item label="Über diesen Dienst">{{ $setting->description }}</x-vdbs.data.detail-item>
                @endif
                @if (filled($setting->purpose))
                    <x-vdbs.data.detail-item label="Zweck der Datenverarbeitung">{{ $setting->purpose }}</x-vdbs.data.detail-item>
                @endif
                @if (filled($setting->contact))
                    <x-vdbs.data.detail-item label="Ansprechperson">{{ $setting->contact }}</x-vdbs.data.detail-item>
                @endif
                @if (filled($setting->privacy_url))
                    <x-vdbs.data.detail-item label="Datenschutz" :href="$setting->privacy_url">Datenschutzinformationen des Systems</x-vdbs.data.detail-item>
                @endif
            </x-vdbs.data.detail-list>
        @endif
    </x-vdbs.cards.card>

    <x-vdbs.cards.card title="Beabsichtigte Datenübertragung" style="margin-top:var(--space-5)">
        <p>Die Vorschau zeigt die aktuell verfügbaren Angaben. Bei späteren Abrufen können sich diese entsprechend deinem Konto und deinen Freigaben ändern.</p>
        <x-vdbs.data.detail-list layout="inline">
            @foreach ($rows as $row)
                <x-vdbs.data.detail-item :label="$row['label']">
                    {{ $row['value'] }}
                    @if ($row['note'])<br><span class="vdbs-hint">{{ $row['note'] }}</span>@endif
                </x-vdbs.data.detail-item>
            @endforeach
        </x-vdbs.data.detail-list>

        @if (in_array('qualifications.catalog.read', $scopeIds, true))
            <x-vdbs.feedback.alert variant="info" style="margin-top:var(--space-4)">
                Der Dienst beantragt außerdem Zugriff auf den Qualifikationskatalog. Dieser Zugriff erfordert zusätzlich eine aktuell berechtigte Verwaltungsrolle.
            </x-vdbs.feedback.alert>
        @endif
    </x-vdbs.cards.card>

    <x-vdbs.disclosure.accordion style="margin-top:var(--space-5)">
        <x-vdbs.disclosure.accordion-item title="Verantwortliche Stelle und Datenschutz">
            <p>{{ $org['organization'] ?? 'VDBS e. V.' }}<br>
                @foreach ($org['address_lines'] ?? [] as $line)
                    {{ $line }}<br>
                @endforeach
                {{ implode(', ', $org['contact_lines'] ?? []) }}
            </p>
            <p><a href="{{ config('portal.legal.privacy_url') }}">Datenschutzerklärung des Vereinsportals</a></p>
            <p>Informationen zur Verarbeitung durch das angebundene System erhalten Sie beim jeweiligen Dienst.</p>
        </x-vdbs.disclosure.accordion-item>
        <x-vdbs.disclosure.accordion-item title="Speicherdauer und Widerruf">
            <p>Das Portal speichert deine ausdrücklich erteilte Freigabe mit Dienst, Berechtigungsbereichen und Zeitpunkt bis zum Widerruf oder zur Löschung deines Kontos beziehungsweise der Anbindung. Zugriffstokens gelten regulär eine Stunde, Erneuerungstokens bis zu 30 Tage.</p>
            <p>Unter „Verbundene Anwendungen“ können Sie die Freigabe widerrufen. Der Widerruf entzieht dem Dienst den weiteren Zugriff über diese Freigabe; bereits beim Dienst gespeicherte Daten werden dadurch nicht automatisch gelöscht.</p>
        </x-vdbs.disclosure.accordion-item>
    </x-vdbs.disclosure.accordion>

    <x-vdbs.feedback.alert variant="info" style="margin-top:var(--space-5)">
        dein Passwort sieht {{ $client->name }} nie. Sie können die Freigabe jederzeit in deinem Konto unter „Verbundene Anwendungen“ widerrufen.
    </x-vdbs.feedback.alert>

    <x-vdbs.actions.button-group style="margin-top:var(--space-5)">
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
    </x-vdbs.actions.button-group>
</x-layouts.app>
