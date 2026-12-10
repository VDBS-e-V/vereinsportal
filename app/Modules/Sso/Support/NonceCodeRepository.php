<?php

namespace App\Modules\Sso\Support;

use App\Modules\Sso\Http\Middleware\GuardAuthorization;
use App\Modules\Sso\Services\OAuthConsents;
use Illuminate\Support\Facades\Cache;
use Laravel\Passport\Bridge\AuthCodeRepository;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;

/**
 * Bindet „nonce“ und „auth_time“ an den konkreten Autorisierungscode statt
 * nur an (Client, Nutzer) - siehe VP-05 in docs/SSO_CONTRACT.md.
 *
 * Hintergrund: {@see GuardAuthorization}
 * kennt den Nonce nur zum Zeitpunkt von GET /oauth/authorize, aber noch
 * keinen Code (den erzeugt League OAuth2 Server erst danach). Die Middleware
 * legt den Nonce deshalb zunächst unter einem (Client, Nutzer)-Schlüssel ab
 * ("Staging"). Dieses Repository holt ihn hier - sobald der tatsächliche
 * Code feststeht - atomar ab (Cache::pull) und legt ihn unter einem auf den
 * Code bezogenen Schlüssel neu ab.
 *
 * Das verkleinert das Zeitfenster für eine Vermischung bei zwei parallelen
 * Anmeldeversuchen desselben Nutzers/Clients (z. B. zwei Browser-Tabs) von
 * „gesamter Login-Vorgang“ auf „Dauer dieser einen Anfrage“. Es schließt die
 * Race-Condition mangels eines Felds für Zusatzdaten in League OAuth2
 * Servers AuthorizationRequest NICHT mathematisch aus - siehe PR-Beschreibung
 * für die ehrliche Einordnung dieser Grenze.
 *
 * auth_time: jeder neu ausgestellte Code markiert einen neuen Anmeldevorgang,
 * daher wird der langlebige (Client, Nutzer)-Wert hier bewusst überschrieben.
 * So überlebt ein Refresh-Token NICHT den auth_time einer früheren Sitzung.
 * TTL orientiert sich an der Refresh-Token-Laufzeit (30 Tage, siehe
 * SsoServiceProvider::boot()).
 *
 * revokeAuthCode() wird von League OAuth2 Server beim Einlösen des Codes
 * (POST /oauth/token, authorization_code-Grant) aufgerufen, kurz bevor die
 * Zugriffs-/ID-Token-Antwort gebaut wird - innerhalb derselben Anfrage, in
 * der auch {@see IdTokenResponse::getExtraParams()} läuft. Deshalb reicht ein
 * als Singleton gebundener Zwischenspeicher ({@see PendingIdTokenClaims})
 * statt eines weiteren Cache-Umwegs.
 */
class NonceCodeRepository extends AuthCodeRepository
{
    public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void
    {
        parent::persistNewAuthCode($authCodeEntity);

        $clientId = (string) $authCodeEntity->getClient()->getIdentifier();
        $userId = $authCodeEntity->getUserIdentifier();

        if ($userId === null) {
            return;
        }

        // Nur eine tatsächlich bestätigte Autorisierungsanfrage speichert eine Zustimmung.
        // Automatische Anmeldungen und Refresh-Token können sie nicht neu anlegen.
        if (request()->is('oauth/authorize') && request()->isMethod('post')
            && (string) request()->user()?->getAuthIdentifier() === (string) $userId
            && (string) request()->input('client_id') === $clientId) {
            app(OAuthConsents::class)->grant($userId, $clientId, array_map(
                fn (ScopeEntityInterface $scope): string => $scope->getIdentifier(),
                $authCodeEntity->getScopes(),
            ));
        }

        $codeId = (string) $authCodeEntity->getIdentifier();
        $now = time();

        Cache::put(IdTokenResponse::authTimeKey($clientId, $userId), $now, now()->addDays(30));
        Cache::put(IdTokenResponse::authTimeByCodeKey($codeId), $now, now()->addMinutes(10));

        $nonce = Cache::pull(IdTokenResponse::nonceKey($clientId, $userId));

        if (is_string($nonce) && $nonce !== '') {
            Cache::put(IdTokenResponse::nonceByCodeKey($codeId), $nonce, now()->addMinutes(10));
        }
    }

    public function revokeAuthCode(string $codeId): void
    {
        parent::revokeAuthCode($codeId);

        $claims = app(PendingIdTokenClaims::class);

        $nonce = Cache::pull(IdTokenResponse::nonceByCodeKey($codeId));

        if (is_string($nonce) && $nonce !== '') {
            $claims->setNonce($nonce);
        }

        $authTime = Cache::pull(IdTokenResponse::authTimeByCodeKey($codeId));

        if (is_int($authTime)) {
            $claims->setAuthTime($authTime);
        }
    }
}
