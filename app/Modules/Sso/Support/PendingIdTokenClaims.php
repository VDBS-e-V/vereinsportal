<?php

namespace App\Modules\Sso\Support;

/**
 * Reicht den Nonce und den auth_time-Zeitstempel innerhalb EINER Anfrage
 * (POST /oauth/token) von {@see NonceCodeRepository::revokeAuthCode()} an
 * {@see IdTokenResponse::getExtraParams()} weiter.
 *
 * Als Singleton gebunden: League OAuth2 Server ruft revokeAuthCode() auf,
 * um den eingelösten Code zu invalidieren, kurz bevor es die Antwort (inkl.
 * ID-Token) baut - beides innerhalb derselben HTTP-Anfrage. Eine Instanz pro
 * Anfrage genügt deshalb als Übergabe, ein zusätzlicher Cache-Umweg ist
 * dafür nicht nötig.
 */
class PendingIdTokenClaims
{
    private ?string $nonce = null;

    private ?int $authTime = null;

    public function setNonce(string $nonce): void
    {
        $this->nonce = $nonce;
    }

    public function nonce(): ?string
    {
        return $this->nonce;
    }

    public function setAuthTime(int $authTime): void
    {
        $this->authTime = $authTime;
    }

    public function authTime(): ?int
    {
        return $this->authTime;
    }
}
