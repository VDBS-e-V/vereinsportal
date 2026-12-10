<?php

namespace App\Modules\Sso\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Enums\AuditEvent;
use App\Modules\Audit\Support\AuditLog;
use App\Modules\Sso\Services\OAuthClients;
use App\Modules\Sso\Services\OAuthConsents;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Konto › Verbundene Anwendungen: Systeme, bei denen das Konto über das Portal angemeldet wurde, mit Widerruf. */
class ConnectedAppController extends Controller
{
    public function __construct(private readonly OAuthClients $clients, private readonly OAuthConsents $consents) {}

    public function index(Request $request): View
    {
        return view('sso.connected', ['apps' => $this->consents->applications($request->user())]);
    }

    public function destroy(Request $request, string $client): RedirectResponse
    {
        $user = $request->user();
        $found = $this->clients->find($client);

        $this->consents->withdraw($user, $client);
        AuditLog::record(AuditEvent::OauthAppRevoked, $user, $user, ['anwendungen' => $found->name ?? $client, 'portal_sitzung_beendet' => false]);

        return redirect()->route('account.apps')->with('status', 'Die Freigabe wurde widerrufen. Das System muss Sie beim nächsten Mal neu anmelden.');
    }
}
