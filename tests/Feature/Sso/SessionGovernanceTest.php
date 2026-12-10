<?php

use App\Modules\Access\Enums\UserStatus;
use App\Modules\Access\Models\User;
use App\Modules\AccessGovernance\Enums\RoleAssignmentSource;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Models\Role;
use App\Modules\AccessGovernance\Models\RoleAssignment;
use App\Modules\AccessGovernance\Services\RoleAssignments;
use App\Modules\People\Models\Person;
use App\Modules\Sso\Services\OAuthClients;
use App\Modules\Sso\Services\OAuthKeys;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;

/*
 * VP-04 laut VEREINSPORTAL_REQUIREMENTS.md: ein Rollenentzug oder eine Kontosperrung soll nicht erst beim
 * Ablauf eines bereits ausgestellten Tokens wirken, sondern beim nächsten Abruf (Userinfo) und darf durch
 * eine Tokenerneuerung (Refresh) nicht unterlaufen werden.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);
    app(OAuthKeys::class)->ensure();
});

function vp4User(?RoleKey $role = RoleKey::Coordination): User
{
    $person = Person::factory()->create(['first_name' => 'Robin', 'last_name' => 'Muster']);
    $user = User::factory()->create(['person_id' => $person->id, 'email' => $person->email, 'email_verified_at' => now()]);

    if ($role !== null) {
        RoleAssignment::query()->create(['user_id' => $user->id, 'role_id' => Role::query()->where('key', $role->value)->value('id'), 'source' => RoleAssignmentSource::Manual, 'starts_at' => now()->subMinute()]);
    }

    return $user;
}

function vp4Client(array $roles = ['coordination', 'board_member'])
{
    $admin = vp4User(RoleKey::Administration);

    return app(OAuthClients::class)->create(['name' => 'MethodenMatrix', 'redirect_uris' => 'https://mm.example.org/cb', 'confidential' => true, 'roles' => $roles, 'show_consent' => false], $admin);
}

/** Vollständiger Autorisierungscode-Ablauf mit PKCE; liefert Zugriffs- und Refresh-Token. */
function vp4Flow($test, User $user, $client, string $scope = 'openid profile'): array
{
    $redirect = (string) $client->redirect_uris[0];
    $verifier = str_repeat('a1B2c3D4e5', 6);
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

    $auth = $test->actingAs($user)->get('/oauth/authorize?'.http_build_query(['client_id' => $client->getKey(), 'redirect_uri' => $redirect, 'response_type' => 'code', 'scope' => $scope, 'state' => 'xyz', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256']));
    $auth->assertRedirect();
    parse_str((string) parse_url($auth->headers->get('Location'), PHP_URL_QUERY), $query);

    $body = $test->post('/oauth/token', ['grant_type' => 'authorization_code', 'client_id' => $client->getKey(), 'client_secret' => $client->plainSecret, 'redirect_uri' => $redirect, 'code' => $query['code'] ?? '', 'code_verifier' => $verifier])->assertOk()->json();

    app('auth')->forgetGuards();

    return $body;
}

function vp4EndRole(User $user, RoleKey $role): void
{
    $assignment = RoleAssignment::query()->where('user_id', $user->id)->where('role_id', Role::query()->where('key', $role->value)->value('id'))->whereNull('ends_at')->first();
    app(RoleAssignments::class)->end($assignment);
}

it('still serves userinfo while the token is fresh and the role is still allowed', function () {
    $client = vp4Client();
    $user = vp4User(RoleKey::Coordination);
    $body = vp4Flow($this, $user, $client);

    $this->withHeader('Authorization', 'Bearer '.$body['access_token'])->getJson('/oauth/userinfo')->assertOk();
});

it('rejects userinfo once the account no longer holds a role the connection allows, even with an unexpired token', function () {
    $client = vp4Client(['coordination']);
    $user = vp4User(RoleKey::Coordination);
    $body = vp4Flow($this, $user, $client);

    $this->withHeader('Authorization', 'Bearer '.$body['access_token'])->getJson('/oauth/userinfo')->assertOk();

    vp4EndRole($user, RoleKey::Coordination);

    // Das Token selbst bleibt unverändert aktiv (kein Widerruf, keine Ablaufänderung) - die Ablehnung kommt
    // ausschließlich aus der neuen Rollenprüfung bei jedem Abruf, nicht aus dem Tokenstatus.
    expect(DB::table('oauth_access_tokens')->where('user_id', $user->id)->where('revoked', false)->count())->toBeGreaterThan(0);
    $this->withHeader('Authorization', 'Bearer '.$body['access_token'])->getJson('/oauth/userinfo')->assertUnauthorized();
});

it('rejects userinfo once a connection tightens its allowed roles, even for an account unchanged since login', function () {
    $client = vp4Client(['coordination', 'board_member']);
    $user = vp4User(RoleKey::Coordination);
    $body = vp4Flow($this, $user, $client);

    $this->withHeader('Authorization', 'Bearer '.$body['access_token'])->getJson('/oauth/userinfo')->assertOk();

    app(OAuthClients::class)->update($client, ['name' => 'MethodenMatrix', 'redirect_uris' => 'https://mm.example.org/cb', 'roles' => ['board_member'], 'show_consent' => false], vp4User(RoleKey::Administration));

    $this->withHeader('Authorization', 'Bearer '.$body['access_token'])->getJson('/oauth/userinfo')->assertUnauthorized();
});

it('does not let a refresh token revive access after the account was disabled', function () {
    $client = vp4Client();
    $user = vp4User(RoleKey::Coordination);
    $body = vp4Flow($this, $user, $client);

    $user->forceFill(['status' => UserStatus::Disabled])->save();

    $refreshed = $this->post('/oauth/token', ['grant_type' => 'refresh_token', 'refresh_token' => $body['refresh_token'], 'client_id' => $client->getKey(), 'client_secret' => $client->plainSecret, 'scope' => 'openid profile'])->assertOk()->json();

    // Der Austausch selbst gelingt auf HTTP-Ebene (League prüft hier keine Kontorolle), aber das neu
    // ausgestellte Token wurde durch den Listener sofort widerrufen und trägt beim nächsten Abruf nicht.
    $this->withHeader('Authorization', 'Bearer '.$refreshed['access_token'])->getJson('/oauth/userinfo')->assertUnauthorized();
});

it('does not let a refresh token revive access after the role required by the connection was revoked', function () {
    $client = vp4Client(['coordination']);
    $user = vp4User(RoleKey::Coordination);
    $body = vp4Flow($this, $user, $client);

    vp4EndRole($user, RoleKey::Coordination);

    $refreshed = $this->post('/oauth/token', ['grant_type' => 'refresh_token', 'refresh_token' => $body['refresh_token'], 'client_id' => $client->getKey(), 'client_secret' => $client->plainSecret, 'scope' => 'openid profile'])->assertOk()->json();

    $this->withHeader('Authorization', 'Bearer '.$refreshed['access_token'])->getJson('/oauth/userinfo')->assertUnauthorized();
});

it('still lets an unaffected connection refresh normally', function () {
    $client = vp4Client();
    $user = vp4User(RoleKey::Coordination);
    $body = vp4Flow($this, $user, $client);

    $refreshed = $this->post('/oauth/token', ['grant_type' => 'refresh_token', 'refresh_token' => $body['refresh_token'], 'client_id' => $client->getKey(), 'client_secret' => $client->plainSecret, 'scope' => 'openid profile'])->assertOk()->json();

    $this->withHeader('Authorization', 'Bearer '.$refreshed['access_token'])->getJson('/oauth/userinfo')->assertOk();
});

it('rejects catalog access when the connection tightens its allowed roles', function () {
    $client = vp4Client();
    $user = vp4User(RoleKey::Coordination);
    $body = vp4Flow($this, $user, $client, 'openid qualifications.catalog.read');

    $this->withHeader('Authorization', 'Bearer '.$body['access_token'])->getJson('/api/v1/qualifications')->assertOk();

    app(OAuthClients::class)->update($client, ['name' => 'MethodenMatrix', 'redirect_uris' => 'https://mm.example.org/cb', 'roles' => ['board_member'], 'show_consent' => false], vp4User(RoleKey::Administration));

    $this->withHeader('Authorization', 'Bearer '.$body['access_token'])->getJson('/api/v1/qualifications')->assertUnauthorized();
});
