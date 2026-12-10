<?php

namespace App\Modules\Sso\Services;

use App\Modules\Access\Models\User;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Support\Capabilities;
use App\Modules\Audit\Enums\AuditEvent;
use App\Modules\Audit\Support\AuditLog;
use App\Modules\Sso\Models\OAuthClientSetting;
use App\Modules\Sso\Models\OAuthConsent;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;

/** Anbindungen (OAuth-Clients) anlegen, ändern, sperren, löschen. Geheimnisse sind nur direkt nach dem Anlegen oder Erneuern lesbar, gespeichert wird nur der Hash. */
final class OAuthClients
{
    private const MAX_REDIRECTS = 10;

    public function __construct(private readonly ClientRepository $clients) {}

    /** Rollen, die sich standardmäßig anmelden dürfen (Mitarbeitende, Koordination, Bildungsreferenten, Geschäftsstelle, Vorstand). @return list<string> */
    public static function defaultRoles(): array
    {
        return [RoleKey::Administration->value, RoleKey::AdministrationStaff->value, RoleKey::Coordination->value, RoleKey::EducationCoordination->value, RoleKey::BoardMember->value, RoleKey::Employee->value, RoleKey::ManagingDirector->value];
    }

    /** @return array<string, string> Rollenschlüssel => Bezeichnung */
    public static function roleOptions(): array
    {
        return collect(RoleKey::cases())->reject(fn (RoleKey $role): bool => $role === RoleKey::Guest)->mapWithKeys(fn (RoleKey $role): array => [$role->value => $role->label()])->all();
    }

    /** @return Collection<int, Client> */
    public function all(): Collection
    {
        return Passport::client()->newQuery()->orderBy('name')->get()->filter(fn (Client $client): bool => $client->hasGrantType('authorization_code'))->values();
    }

    public function find(string $id): ?Client
    {
        return $this->clients->find($id);
    }

    /**
     * Ob das Konto gerade noch für diese Anbindung zugelassen ist: aktiv und - sofern die Anbindung Rollen
     * einschränkt - mit einer ihrer aktuell erlaubten Rollen. Dieselbe Prüfung wie beim Anmelden
     * (GuardAuthorization), hier zusätzlich bei jedem geschützten Zugriff (Userinfo, Qualifikationskatalog)
     * und bei jeder Tokenausstellung angewendet (VP-04 laut VEREINSPORTAL_REQUIREMENTS.md): ein Rollenentzug
     * oder eine Kontosperrung sollen nicht erst beim Ablauf des Tokens wirken, sondern beim nächsten Abruf.
     */
    public function userStillAllowed(User $user, string $clientId): bool
    {
        if (! OidcClaims::usable($user)) {
            return false;
        }

        $setting = OAuthClientSetting::query()->where('client_id', $clientId)->first();
        $allowed = (array) ($setting?->allowed_roles ?? []);

        return $setting === null || $allowed === [] || array_intersect($allowed, Capabilities::activeRoleKeys($user)) !== [];
    }

    /**
     * Anbindungen, bei denen das Konto derzeit über ein nicht widerrufenes, nicht abgelaufenes Token verbunden ist.
     *
     * @return list<array{id: string, name: string, description: ?string, since: Carbon}>
     */
    public function connectedApps(User $user): array
    {
        $rows = DB::table('oauth_access_tokens')->where('user_id', $user->getKey())->where('revoked', false)->where('expires_at', '>', now())->orderByDesc('created_at')->get(['client_id', 'created_at']);
        $apps = [];

        foreach ($rows->groupBy('client_id') as $clientId => $group) {
            $client = $this->find((string) $clientId);

            if ($client === null || $client->revoked) {
                continue;
            }

            $description = OAuthClientSetting::query()->where('client_id', (string) $clientId)->value('description');
            $apps[] = ['id' => (string) $clientId, 'name' => (string) $client->name, 'description' => $description !== null ? (string) $description : null, 'since' => Carbon::parse($group->min('created_at'))];
        }

        return $apps;
    }

    public function settings(Client $client): OAuthClientSetting
    {
        return OAuthClientSetting::query()->firstOrNew(['client_id' => (string) $client->getKey()], ['show_consent' => true, 'allowed_roles' => self::defaultRoles()]);
    }

    /**
     * @param  array<string, mixed>  $input  name, redirect_uris (Text), confidential, roles, description, contact, show_consent
     *
     * @throws DomainException
     */
    public function create(array $input, User $by): Client
    {
        [$name, $uris, $roles] = $this->checked($input);
        $input['privacy_url'] = $this->checkedPrivacyUrl($input['privacy_url'] ?? null);
        $input['frontchannel_logout_uri'] = $this->checkedLogoutUri($input['frontchannel_logout_uri'] ?? null, $uris);

        $client = $this->clients->createAuthorizationCodeGrantClient($name, $uris, ! array_key_exists('confidential', $input) || (bool) $input['confidential']);

        OAuthClientSetting::query()->create($this->settingData($client, $input, $roles) + ['created_by_user_id' => $by->id]);
        AuditLog::record(AuditEvent::OauthClientCreated, $by, null, ['anbindung' => $name]);

        return $client;
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws DomainException
     */
    public function update(Client $client, array $input, User $by): Client
    {
        [$name, $uris, $roles] = $this->checked($input);
        $input['privacy_url'] = $this->checkedPrivacyUrl($input['privacy_url'] ?? null);
        $input['frontchannel_logout_uri'] = $this->checkedLogoutUri($input['frontchannel_logout_uri'] ?? null, $uris);

        $this->clients->update($client, $name, $uris);
        $setting = $this->settings($client);
        $setting->fill($this->settingData($client, $input, $roles))->save();
        AuditLog::record(AuditEvent::OauthClientChanged, $by, null, ['anbindung' => $name, 'aktion' => 'geändert']);

        return $client->refresh();
    }

    /** Erzeugt ein neues Geheimnis und liefert es einmalig im Klartext. */
    public function renewSecret(Client $client, User $by): string
    {
        $plain = Str::random(40);
        $client->forceFill(['secret' => $plain])->save();
        AuditLog::record(AuditEvent::OauthClientChanged, $by, null, ['anbindung' => (string) $client->name, 'aktion' => 'Geheimnis erneuert']);

        return $plain;
    }

    /** Sperrt (widerruft alle Tokens) oder entsperrt eine Anbindung. */
    public function setBlocked(Client $client, bool $blocked, User $by): void
    {
        $client->forceFill(['revoked' => $blocked])->save();

        if ($blocked) {
            $this->revokeTokens($client);
        }

        AuditLog::record(AuditEvent::OauthClientChanged, $by, null, ['anbindung' => (string) $client->name, 'aktion' => $blocked ? 'gesperrt' : 'entsperrt']);
    }

    public function delete(Client $client, User $by): void
    {
        $name = (string) $client->name;
        $id = (string) $client->getKey();

        $logo = $this->settings($client)->logo_path;

        DB::transaction(function () use ($client, $id): void {
            $this->revokeTokens($client);
            $this->clients->delete($client);
            $client->delete();
            OAuthClientSetting::query()->where('client_id', $id)->delete();
            OAuthConsent::query()->where('client_id', $id)->delete();
        });

        if (filled($logo)) {
            Storage::disk('local')->delete($logo);
        }

        AuditLog::record(AuditEvent::OauthClientDeleted, $by, null, ['anbindung' => $name]);
    }

    public function saveLogo(Client $client, UploadedFile $file): void
    {
        $extension = match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            default => throw new DomainException('Das Logo muss ein PNG, JPEG oder WebP sein.'),
        };

        $setting = $this->settings($client);
        $previous = $setting->logo_path;
        $path = $file->storeAs('sso-logos', Str::uuid().'.'.$extension, 'local');

        if ($path === false) {
            throw new DomainException('Das Logo konnte nicht gespeichert werden.');
        }

        $setting->fill(['logo_path' => $path])->save();

        if (filled($previous)) {
            Storage::disk('local')->delete($previous);
        }
    }

    public function removeLogo(Client $client): void
    {
        $setting = $this->settings($client);
        $path = $setting->logo_path;

        if ($setting->exists) {
            $setting->update(['logo_path' => null]);
        }

        if (filled($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    public function revokeTokens(Client $client): void
    {
        $ids = $client->tokens()->pluck('id')->all();

        if ($ids === []) {
            return;
        }

        DB::table('oauth_access_tokens')->whereIn('id', $ids)->update(['revoked' => true]);
        DB::table('oauth_refresh_tokens')->whereIn('access_token_id', $ids)->update(['revoked' => true]);
    }

    /**
     * Widerruft nur die Tokens eines Kontos bei einer Anbindung (nicht die anderer Konten). Umfang bewusst „alle Geräte
     * dieser Anbindung“: es gibt keine einzelne, gerätebezogene Sitzung je Token, daher keine engere Eingrenzung möglich
     * (VP-03 laut VEREINSPORTAL_REQUIREMENTS.md, Abschnitt „alle Geräte“ versus „aktuelle Sitzung“).
     */
    public function revokeUserTokens(User $user, string $clientId): void
    {
        $ids = DB::table('oauth_access_tokens')->where('user_id', $user->getKey())->where('client_id', $clientId)->pluck('id')->all();

        if ($ids === []) {
            return;
        }

        DB::table('oauth_access_tokens')->whereIn('id', $ids)->update(['revoked' => true]);
        DB::table('oauth_refresh_tokens')->whereIn('access_token_id', $ids)->update(['revoked' => true]);
    }

    /**
     * Umleitungsadresse nach einer Abmeldung: nur erlaubt, wenn ihre Herkunft (Schema + Host + Port) zu einer
     * eingetragenen Umleitungsadresse einer nicht gesperrten Anbindung gehört. Bindet die Abmeldung an einen
     * bekannten Client statt an eine beliebige vom Aufrufer übergebene Adresse.
     */
    public function isAllowedRedirectTarget(string $target): bool
    {
        $origin = self::origin($target);

        if ($origin === null) {
            return false;
        }

        foreach ($this->all() as $client) {
            if ($client->revoked) {
                continue;
            }

            foreach ($client->redirect_uris as $uri) {
                if (self::origin((string) $uri) === $origin) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function origin(string $uri): ?string
    {
        $parts = parse_url($uri);

        if (! $parts || empty($parts['scheme']) || empty($parts['host']) || ! in_array(strtolower($parts['scheme']), ['https', 'http'], true)) {
            return null;
        }

        return strtolower($parts['scheme']).'://'.strtolower($parts['host']).(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    /**
     * Prüft Name, Umleitungsadressen und Rollen.
     *
     * @param  array<string, mixed>  $input
     * @return array{0: string, 1: list<string>, 2: list<string>}
     *
     * @throws DomainException
     */
    private function checked(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));

        if ($name === '') {
            throw new DomainException('Bitte geben Sie der Anbindung einen Namen.');
        }

        $uris = collect(preg_split('/\R/', (string) ($input['redirect_uris'] ?? '')) ?: [])->map(fn ($line) => trim((string) $line))->filter()->unique()->values()->all();

        if ($uris === []) {
            throw new DomainException('Bitte geben Sie mindestens eine Umleitungsadresse an.');
        }

        if (count($uris) > self::MAX_REDIRECTS) {
            throw new DomainException('Es sind höchstens '.self::MAX_REDIRECTS.' Umleitungsadressen möglich.');
        }

        foreach ($uris as $uri) {
            $this->assertRedirect($uri);
        }

        $roles = array_values(array_intersect(array_map('strval', (array) ($input['roles'] ?? [])), array_keys(self::roleOptions())));

        if ($roles === []) {
            throw new DomainException('Bitte wählen Sie mindestens eine Rolle, die sich anmelden darf.');
        }

        return [Str::limit($name, 100, ''), $uris, $roles];
    }

    /**
     * Adresse der Datenschutzinformationen des Systems: leer oder https.
     *
     * @throws DomainException
     */
    private function checkedPrivacyUrl(mixed $value): ?string
    {
        $url = trim((string) $value);

        if ($url === '') {
            return null;
        }

        if (strlen($url) > 255 || ! str_starts_with(strtolower($url), 'https://') || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new DomainException('Die Adresse der Datenschutzinformationen muss mit https:// beginnen.');
        }

        return $url;
    }

    /** @param  list<string> $redirectUris */
    private function checkedLogoutUri(mixed $value, array $redirectUris): ?string
    {
        $uri = trim((string) $value);

        if ($uri === '') {
            return null;
        }

        $parts = parse_url($uri);
        $origin = self::origin($uri);

        if ($parts === false || $origin === null || strlen($uri) > 255 || filter_var($uri, FILTER_VALIDATE_URL) === false
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment']) || str_contains($uri, '*')
            || ! in_array($origin, array_map(self::origin(...), $redirectUris), true)) {
            throw new DomainException('Die Abmelde-Adresse muss dieselbe Herkunft (Schema, Host und Port) wie eine Umleitungsadresse haben und darf keine Zugangsdaten, Fragmente oder Platzhalter enthalten.');
        }

        $this->assertRedirect($uri);

        return $uri;
    }

    /** @throws DomainException */
    private function assertRedirect(string $uri): void
    {
        $parts = parse_url($uri);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $local = in_array($host, ['localhost', '127.0.0.1'], true) && app()->environment(['local', 'testing']);

        if ($parts === false || $host === '' || isset($parts['fragment']) || str_contains($uri, '*') || ! ($scheme === 'https' || ($scheme === 'http' && $local))) {
            throw new DomainException('Die Umleitungsadresse „'.Str::limit($uri, 80).'“ ist nicht erlaubt. Sie muss mit https:// beginnen, darf kein # und keinen Platzhalter enthalten.');
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  list<string>  $roles
     * @return array<string, mixed>
     */
    private function settingData(Client $client, array $input, array $roles): array
    {
        return [
            'client_id' => (string) $client->getKey(),
            'allowed_roles' => $roles,
            'description' => Str::limit(trim((string) ($input['description'] ?? '')), 1000, '') ?: null,
            'purpose' => Str::limit(trim((string) ($input['purpose'] ?? '')), 2000, '') ?: null,
            'privacy_url' => $input['privacy_url'] ?? null,
            'frontchannel_logout_uri' => $input['frontchannel_logout_uri'] ?? null,
            'contact' => Str::limit(trim((string) ($input['contact'] ?? '')), 190, '') ?: null,
            'show_consent' => ! array_key_exists('show_consent', $input) || (bool) $input['show_consent'],
        ];
    }
}
