<?php

namespace App\Modules\Sso\Listeners;

use App\Modules\Access\Models\User;
use App\Modules\Sso\Services\OAuthClients;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Events\AccessTokenCreated;

/**
 * Läuft bei jeder Tokenausstellung (Erstanmeldung UND Token-Erneuerung über das Refresh-Token) und prüft
 * erneut, ob das Konto für die Anbindung noch zugelassen ist. Ohne diese Prüfung könnte ein noch gültiges
 * Refresh-Token nach einem Rollenentzug oder einer Kontosperrung weiterhin ein frisches, voll
 * funktionsfähiges Zugriffstoken erzeugen (VP-04 laut VEREINSPORTAL_REQUIREMENTS.md: „Token-Erneuerung darf
 * entzogene Rechte nicht wiederherstellen“). Widerruft das soeben ausgestellte Token (und sein Refresh-
 * Token) sofort statt die Ausstellung selbst zu verhindern - zum Zeitpunkt dieses Ereignisses ist sie
 * bereits erfolgt -, sodass der nächste geschützte Zugriff damit fehlschlägt.
 */
class RevokeTokenForDisallowedAccount
{
    public function __construct(private readonly OAuthClients $clients) {}

    public function handle(AccessTokenCreated $event): void
    {
        if ($event->userId === null) {
            return;
        }

        $user = User::find($event->userId);

        if ($user !== null && $this->clients->userStillAllowed($user, $event->clientId)) {
            return;
        }

        DB::table('oauth_access_tokens')->where('id', $event->tokenId)->update(['revoked' => true]);
        DB::table('oauth_refresh_tokens')->where('access_token_id', $event->tokenId)->update(['revoked' => true]);
    }
}
