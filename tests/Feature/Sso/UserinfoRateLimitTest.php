<?php

use App\Modules\Sso\Services\OAuthKeys;
use Database\Seeders\RoleSeeder;

/*
 * VP-05 laut VEREINSPORTAL_REQUIREMENTS.md: /oauth/userinfo braucht einen benannten Limiter nach
 * (Anbindung, Konto) statt eines pauschalen Kontingents je Konto, ergänzt um eine Grenze je Anbindung und
 * einen Schutz für Anfragen ohne gültigen Bearer-Token (die zuvor den Limiter wegen der
 * Middleware-Reihenfolge gar nicht erst erreichten). CACHE_STORE=array in phpunit.xml: jeder Test bekommt
 * eine frische Anwendung und damit ein leeres Kontingent, ohne manuelles Zurücksetzen.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);
    app(OAuthKeys::class)->ensure();
});

it('throttles requests without a usable bearer token by ip, separately from any account quota', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->getJson('/oauth/userinfo')->assertUnauthorized();
    }

    // Die 61. Anfrage von derselben Adresse trifft auf das IP-Kontingent (429), nicht mehr auf die
    // normale 401-Antwort wegen fehlenden Tokens - vorher lief jede dieser Anfragen am Limiter vorbei,
    // weil `auth:api` vor dem Limiter stand und bereits mit 401 abbrach.
    $this->getJson('/oauth/userinfo')->assertStatus(429);
});

it('keeps separate userinfo quotas per connection, even for the same account', function () {
    $user = odUser();
    $clientA = odClient();
    $clientB = odClient(['name' => 'Moodle']);

    $tokenA = odFlow($this, $user, $clientA)['token']->json()['access_token'];
    app('auth')->forgetGuards();
    $tokenB = odFlow($this, $user, $clientB)['token']->json()['access_token'];
    app('auth')->forgetGuards();

    for ($i = 0; $i < 120; $i++) {
        $this->withHeader('Authorization', 'Bearer '.$tokenA)->getJson('/oauth/userinfo')->assertOk();
        app('auth')->forgetGuards();
    }

    // Anbindung A hat ihr Kontingent für dieses Konto ausgeschöpft ...
    $this->withHeader('Authorization', 'Bearer '.$tokenA)->getJson('/oauth/userinfo')->assertStatus(429);
    app('auth')->forgetGuards();

    // ... Anbindung B für dasselbe Konto ist davon unberührt, weil sie ein eigenes Kontingent hat.
    $this->withHeader('Authorization', 'Bearer '.$tokenB)->getJson('/oauth/userinfo')->assertOk();
});
