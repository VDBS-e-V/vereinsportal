<?php

use App\Modules\Access\Models\User;
use App\Modules\AccessGovernance\Enums\RoleAssignmentSource;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Models\Role;
use App\Modules\AccessGovernance\Models\RoleAssignment;
use App\Modules\Audit\Models\AuditEntry;
use App\Modules\People\Models\Person;
use App\Modules\Sso\Services\OAuthClients;
use App\Modules\Sso\Services\OAuthKeys;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);
    app(OAuthKeys::class)->ensure();
});

function slUser(): User
{
    $person = Person::factory()->create(['first_name' => 'Jana', 'last_name' => 'Beispiel']);
    $user = User::factory()->create(['person_id' => $person->id, 'email' => $person->email, 'email_verified_at' => now()]);
    RoleAssignment::query()->create(['user_id' => $user->id, 'role_id' => Role::query()->where('key', RoleKey::Coordination->value)->value('id'), 'source' => RoleAssignmentSource::Manual, 'starts_at' => now()->subMinute()]);

    return $user;
}

function slClient(string $name, string $redirect = 'https://app.example.org/cb')
{
    $admin = slUser();

    return app(OAuthClients::class)->create(['name' => $name, 'redirect_uris' => $redirect, 'confidential' => true, 'roles' => ['coordination', 'board_member'], 'show_consent' => false], $admin);
}

/**
 * Vollständiger Autorisierungscode-Ablauf; liefert das genutzte Access-Token. Die Umleitungsadresse wird
 * immer vom übergebenen Client selbst gelesen (statt separat übergeben), damit sie nie versehentlich von
 * der tatsächlich registrierten Adresse abweicht.
 */
function slConnect($test, User $user, $client): string
{
    $redirect = (string) $client->redirect_uris[0];
    $verifier = str_repeat('a1B2c3D4e5', 6);
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

    $auth = $test->actingAs($user)->get('/oauth/authorize?'.http_build_query(['client_id' => $client->getKey(), 'redirect_uri' => $redirect, 'response_type' => 'code', 'scope' => 'openid', 'state' => 'xyz', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256']));
    $auth->assertRedirect();
    parse_str((string) parse_url($auth->headers->get('Location'), PHP_URL_QUERY), $query);

    $token = $test->post('/oauth/token', ['grant_type' => 'authorization_code', 'client_id' => $client->getKey(), 'client_secret' => $client->plainSecret, 'redirect_uri' => $redirect, 'code' => $query['code'] ?? '', 'code_verifier' => $verifier])->assertOk()->json();

    app('auth')->forgetGuards();

    return $token['access_token'];
}

function slActiveTokenCount(string $clientId, User $user): int
{
    return DB::table('oauth_access_tokens')->where('user_id', $user->id)->where('client_id', $clientId)->where('revoked', false)->count();
}

it('requires login to open the selective logout page', function () {
    $client = slClient('MethodenMatrix');

    $this->get(route('account.apps.logout.show', ['client_id' => $client->getKey()]))->assertRedirect(route('login'));
});

it('rejects an unknown or locked client id for the selective logout page', function () {
    $user = slUser();

    $this->actingAs($user)->get(route('account.apps.logout.show', ['client_id' => 'unbekannt']))->assertNotFound();

    $blocked = slClient('Gesperrt');
    app(OAuthClients::class)->setBlocked($blocked, true, $user);
    $this->actingAs($user)->get(route('account.apps.logout.show', ['client_id' => $blocked->getKey()]))->assertNotFound();
});

it('shows the initiating app and the other connected apps to choose from', function () {
    $user = slUser();
    $mm = slClient('MethodenMatrix');
    $other = slClient('Nextcloud', 'https://cloud.example.org/cb');
    $unconnected = slClient('Moodle', 'https://moodle.example.org/cb');

    slConnect($this, $user, $mm);
    slConnect($this, $user, $other);

    $html = $this->actingAs($user)->get(route('account.apps.logout.show', ['client_id' => $mm->getKey()]))->assertOk()->getContent();

    expect($html)->toContain('MethodenMatrix')->toContain('Nextcloud')->not->toContain('Moodle');
    expect($unconnected)->not->toBeNull(); // nur angelegt, um die Abwesenheit im obigen assert zu belegen
});

it('revokes only the selected apps, leaves the portal and the other apps signed in, and logs it', function () {
    $user = slUser();
    $mm = slClient('MethodenMatrix');
    $alsoSelected = slClient('Nextcloud', 'https://cloud.example.org/cb');
    $notSelected = slClient('Moodle', 'https://moodle.example.org/cb');

    slConnect($this, $user, $mm);
    slConnect($this, $user, $alsoSelected);
    slConnect($this, $user, $notSelected);

    $this->actingAs($user)
        ->post(route('account.apps.logout.store'), ['client_id' => $mm->getKey(), 'additional_client_ids' => [$alsoSelected->getKey()]])
        ->assertRedirect(route('account.apps'));

    expect(slActiveTokenCount($mm->getKey(), $user))->toBe(0)
        ->and(slActiveTokenCount($alsoSelected->getKey(), $user))->toBe(0)
        ->and(slActiveTokenCount($notSelected->getKey(), $user))->toBe(1);

    // Portal-Websitzung bleibt bestehen, da nicht ausgewählt.
    $this->get(route('account.home'))->assertOk();

    $entry = AuditEntry::query()->latest('id')->first();
    expect($entry->event)->toBe('oauth.app_revoked')
        ->and($entry->context['anwendungen'] ?? null)->toContain('MethodenMatrix')
        ->and($entry->context['portal_sitzung_beendet'] ?? null)->toBeFalse();
});

it('ends the portal session only when explicitly selected', function () {
    $user = slUser();
    $mm = slClient('MethodenMatrix');
    slConnect($this, $user, $mm);

    $this->actingAs($user)
        ->post(route('account.apps.logout.store'), ['client_id' => $mm->getKey(), 'end_portal_session' => '1'])
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

it('ignores a client id the account is not actually connected to', function () {
    $user = slUser();
    $mm = slClient('MethodenMatrix');
    $foreign = slClient('Fremd', 'https://fremd.example.org/cb');
    $otherUser = slUser();
    slConnect($this, $otherUser, $foreign);
    slConnect($this, $user, $mm);

    $this->actingAs($user)
        ->post(route('account.apps.logout.store'), ['client_id' => $mm->getKey(), 'additional_client_ids' => [$foreign->getKey()]])
        ->assertRedirect(route('account.apps'));

    expect(slActiveTokenCount($foreign->getKey(), $otherUser))->toBe(1);
});

it('redirects only to an address registered for an active client, otherwise falls back', function () {
    $user = slUser();
    $mm = slClient('MethodenMatrix', 'https://mm.example.org/cb');
    slConnect($this, $user, $mm);

    $this->actingAs($user)
        ->post(route('account.apps.logout.store'), ['client_id' => $mm->getKey(), 'end_portal_session' => '1', 'post_logout_redirect_uri' => 'https://mm.example.org/nach-abmeldung'])
        ->assertRedirect('https://mm.example.org/nach-abmeldung');

    slConnect($this, $user, $mm);
    $this->actingAs($user)
        ->post(route('account.apps.logout.store'), ['client_id' => $mm->getKey(), 'end_portal_session' => '1', 'post_logout_redirect_uri' => 'https://evil.example.org/'])
        ->assertRedirect(route('home'));
});

it('notifies only selected connected applications with a registered logout URI', function () {
    $user = slUser();
    $mm = slClient('MethodenMatrix');
    $other = slClient('Nextcloud', 'https://cloud.example.org/cb');
    app(OAuthClients::class)->update($other, ['name' => 'Nextcloud', 'redirect_uris' => 'https://cloud.example.org/cb', 'roles' => ['coordination'], 'show_consent' => false, 'frontchannel_logout_uri' => 'https://cloud.example.org/logout'], $user);
    slConnect($this, $user, $mm);
    slConnect($this, $user, $other);

    $this->actingAs($user)->post(route('account.apps.logout.store'), ['client_id' => $mm->getKey(), 'additional_client_ids' => [$other->getKey()]])
        ->assertOk()->assertSee('https://cloud.example.org/logout?iss=');
    expect(slActiveTokenCount($other->getKey(), $user))->toBe(0);
});

it('rejects a frontchannel logout URI on a different origin', function () {
    $client = slClient('Nextcloud', 'https://cloud.example.org/cb');
    expect(fn () => app(OAuthClients::class)->update($client, ['name' => 'Nextcloud', 'redirect_uris' => 'https://cloud.example.org/cb', 'roles' => ['coordination'], 'frontchannel_logout_uri' => 'https://cloud.example.org:8443/logout'], slUser()))->toThrow(DomainException::class);
});
