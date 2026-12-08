<?php

namespace App\Modules\Sso\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Enums\AuditEvent;
use App\Modules\Audit\Support\AuditLog;
use App\Modules\Sso\Services\OAuthClients;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Konto › Verbundene Anwendungen: Systeme, bei denen das Konto über das Portal angemeldet wurde, mit Widerruf. */
class ConnectedAppController extends Controller
{
    public function __construct(private readonly OAuthClients $clients) {}

    public function index(Request $request): View
    {
        return view('sso.connected', ['apps' => $this->clients->connectedApps($request->user())->all()]);
    }

    public function destroy(Request $request, string $client): RedirectResponse
    {
        $user = $request->user();
        $found = $this->clients->find($client);

        $this->clients->revokeUserTokens($user, $client);
        AuditLog::record(AuditEvent::OauthAppRevoked, $user, $user, ['anwendungen' => $found->name ?? $client, 'portal_sitzung_beendet' => false]);

        return redirect()->route('account.apps')->with('status', 'Die Freigabe wurde widerrufen. Das System muss Sie beim nächsten Mal neu anmelden.');
    }
}
