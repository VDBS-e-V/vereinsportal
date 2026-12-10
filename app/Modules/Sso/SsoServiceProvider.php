<?php

namespace App\Modules\Sso;

use App\Modules\Sso\Console\EnsureOAuthKeys;
use App\Modules\Sso\Http\Middleware\GuardAuthorization;
use App\Modules\Sso\Listeners\RevokeTokenForDisallowedAccount;
use App\Modules\Sso\Models\OAuthClient;
use App\Modules\Sso\Services\OidcClaims;
use App\Modules\Sso\Support\IdTokenResponse;
use App\Modules\Sso\Support\NonceCodeRepository;
use App\Modules\Sso\Support\PendingIdTokenClaims;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Bridge\AuthCodeRepository;
use Laravel\Passport\Events\AccessTokenCreated;
use Laravel\Passport\Passport;

/**
 * Modul: SSO.
 *
 * Portal als OIDC/OAuth2-Identity-Provider fuer externe Systeme
 * (Nextcloud, Moodle, Umfragetools) - fuer alle eingeloggten Nutzer,
 * laut Konzept selbst gehostet mit Laravel Passport statt separater
 * IdP-Software.
 *
 * Grant-Type: Authorization Code + PKCE, kein Password-Grant (seit
 * Passport 11 ohnehin entfernt).
 *
 * In dieser Sandbox nicht ausfuehrbar (kein vendor/, PHP 8.3 statt der
 * geforderten 8.4.1). In einer echten Umgebung muessen vor dem ersten
 * Einsatz noch laufen:
 *   php artisan migrate            (legt oauth_* Tabellen an)
 *   php artisan passport:keys      (RSA-Schluesselpaar)
 *   php artisan passport:client --name="Nextcloud" --redirect_uri=...
 *   (je ein weiterer Client fuer Moodle und das Umfragetool)
 */
class SsoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Passport 11+ hat den Password-Grant komplett entfernt - es gibt
        // nichts mehr zu deaktivieren, nur Authorization-Code (+ PKCE)
        // steht zur Verfuegung, was der Konzept-Entscheidung entspricht.

        // Access-Tokens laufen nach 1 Stunde ab, Refresh-Tokens nach
        // 30 Tagen - externe Systeme erneuern transparent im
        // Hintergrund ueber den Refresh-Token.
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));
        Passport::personalAccessTokensExpireIn(now()->addMonths(6));

        Passport::tokensCan(OidcClaims::SCOPES);
        Passport::setDefaultScope(['openid']);
        Passport::authorizationView('sso.authorize');
        Passport::useClientModel(OAuthClient::class);
        Passport::useAuthorizationServerResponseType(new IdTokenResponse);

        // Passport löst Laravel\Passport\Bridge\AuthCodeRepository über den
        // Container per Klassennamen auf (PassportServiceProvider::
        // buildAuthCodeGrant() -> $this->app->make(Bridge\AuthCodeRepository::
        // class)), nicht über ein Interface-Binding. Dieses bind() ersetzt die
        // konkrete Klasse durch unsere Erweiterung, die „nonce“ und
        // „auth_time“ an den Code bindet (VP-05, siehe NonceCodeRepository).
        // Passports eigener AuthorizationServer wird selbst erst lazy (als
        // Singleton-Closure) aufgelöst, sobald eine OAuth-Route getroffen
        // wird - also lange nach dem Boot aller Service-Provider - weshalb
        // die Reihenfolge zu PassportServiceProvider hier keine Rolle spielt.
        $this->app->bind(AuthCodeRepository::class, NonceCodeRepository::class);
        $this->app->singleton(PendingIdTokenClaims::class);

        $this->app['router']->pushMiddlewareToGroup('web', GuardAuthorization::class);

        $this->registerUserinfoRateLimiter();

        // VP-04: ein Rollenentzug oder eine Kontosperrung darf eine Tokenerneuerung nicht überleben.
        Event::listen(AccessTokenCreated::class, RevokeTokenForDisallowedAccount::class);

        $this->loadRoutesFrom(__DIR__.'/Http/routes.php');

        // Auch bei Aufrufen über den Browser (Systemsteuerung, Einrichtung) müssen die Befehle bekannt sein, nicht nur auf der Konsole
        $this->commands([EnsureOAuthKeys::class]);
    }

    /**
     * Benannter Limiter für /oauth/userinfo (VP-05 laut VEREINSPORTAL_REQUIREMENTS.md): der eingebaute
     * `throttle:120,1` schlüsselt bei angemeldeten Nutzern ausschließlich nach deren Benutzer-ID
     * (Illuminate\Routing\Middleware\ThrottleRequests::resolveRequestSignature() - kein pauschaler
     * IP-Bucket, aber eben auch keine Anbindung berücksichtigt): alle Anbindungen desselben Kontos teilen
     * sich damit ein gemeinsames Kontingent, sodass eine vielbeschäftigte Anbindung eine andere, ruhigere
     * Anbindung desselben Kontos leerschöpfen könnte. Hier stattdessen drei getrennte Kontingente:
     * - je (Anbindung, Konto): die eigentliche Nutzungsgrenze, wie zuvor bei 120/Minute.
     * - je Anbindung, über alle Konten hinweg: fängt eine fehlerhafte oder ungewöhnlich aktive Anbindung ab,
     *   bevor sie einzelnen Konten das Kontingent streitig macht.
     * - ohne erkennbares Konto (fehlender, ungültiger oder abgelaufener Bearer-Token): ausschließlich nach
     *   IP, deutlich enger - dieser Fall lief bisher am Limiter vorbei, weil `auth:api` vor `throttle:120,1`
     *   stand und bei ungültigem Token bereits mit 401 abbrach, ohne das Kontingent zu berühren. Die Route
     *   verzichtet deshalb jetzt ganz auf die Middleware `auth:api` (siehe routes.php) - Laravels fest
     *   codierte Standard-Middleware-Priorität ordnet AuthenticatesRequests sonst immer vor
     *   ThrottleRequests ein, unabhängig von der in der Route angegebenen Reihenfolge.
     *
     * Die Zahlen sind eine konservative Schätzung (siehe PR-Beschreibung), keine auf echter STRATO-Last
     * gemessenen Werte - ein echter Lasttest auf der Zielumgebung steht noch aus.
     */
    private function registerUserinfoRateLimiter(): void
    {
        RateLimiter::for('oidc-userinfo', function (Request $request) {
            $user = $request->user('api');

            if ($user === null) {
                return Limit::perMinute(60)->by('oidc-userinfo|anon|'.$request->ip());
            }

            // token() liefert bei einem per Bearer-JWT authentifizierten Request ein Laravel\Passport\AccessToken
            // (nicht das Eloquent-Model Token); oauth_client_id steht dort direkt aus den PSR-Request-Attributen
            // zur Verfügung, ohne - anders als client_id - zusätzlich das zugehörige Token-Model nachzuladen.
            // Ein $user ungleich null wurde hier stets über einen Bearer-Token authentifiziert und trägt
            // daher immer ein Token (TokenGuard ruft withAccessToken() nur zusammen mit einem Nutzer auf).
            $clientId = (string) $user->token()->oauth_client_id;

            return [
                Limit::perMinute(120)->by('oidc-userinfo|user|'.$clientId.'|'.$user->getAuthIdentifier()),
                Limit::perMinute(2000)->by('oidc-userinfo|client|'.$clientId),
            ];
        });
    }
}
