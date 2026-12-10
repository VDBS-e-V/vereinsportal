<?php

namespace App\Modules\Sso\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Enums\AuditEvent;
use App\Modules\Audit\Support\AuditLog;
use App\Modules\Sso\Services\OAuthClients;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Zentrale selektive Abmeldung (VP-03 laut VEREINSPORTAL_REQUIREMENTS.md): eine angebundene Anwendung
 * (z. B. MethodenMatrix) leitet die Browser-Sitzung mit ihrer Client-Kennung hierher, um sich selbst
 * abzumelden und wahlweise weitere verbundene Anwendungen oder die Portal-Websitzung gleich mit zu
 * beenden. Die auslösende Anwendung ist immer Teil der Abmeldung (nicht abwählbar); zusätzliche
 * Anwendungen und die Portal-Websitzung sind ausdrücklich auszuwählen (per Checkbox, Standard: aus).
 *
 * Widerrufen werden ausschließlich Tokens, bei denen das angemeldete Konto selbst bereits verbunden
 * ist; eine im Formular untergeschobene fremde Client-Kennung hat keine Wirkung. Umfang je Anbindung:
 * alle Geräte dieser Anbindung (siehe OAuthClients::revokeUserTokens) - keine Unterscheidung einzelner
 * Sitzungen je Gerät, da Tokens nicht geräteweise unterschieden werden; diese Entscheidung ist hiermit
 * ausdrücklich getroffen und dokumentiert, nicht implizit offengelassen.
 *
 * Ob ein einfacher Tokenwiderruf für eine bestimmte Anbindung genügt oder zusätzlich ein serverseitiger
 * Back-Channel-Logout nötig ist, hängt von der jeweiligen Gegenstelle ab und ist nicht pauschal zu
 * behaupten; ohne Rücksprache/Test mit den einzelnen Anbindungen gilt nur: der Zugriff endet spätestens
 * mit dem nächsten Request, der das Token prüft (Userinfo, geschützte Schnittstellen).
 */
class SelectiveLogoutController extends Controller
{
    public function __construct(private readonly OAuthClients $clients) {}

    public function show(Request $request): View
    {
        $initiating = $this->clients->find((string) $request->query('client_id', ''));

        abort_if($initiating === null || $initiating->revoked, 404, 'Unbekannte oder gesperrte Anwendung.');

        $initiatingId = (string) $initiating->getKey();
        $others = array_values(array_filter($this->clients->connectedApps($request->user()), fn (array $app): bool => $app['id'] !== $initiatingId));

        return view('sso.logout-select', [
            'initiating' => ['id' => $initiatingId, 'name' => (string) $initiating->name],
            'others' => $others,
            'postLogoutRedirectUri' => (string) $request->query('post_logout_redirect_uri', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse|View
    {
        $data = $request->validate([
            'client_id' => ['required', 'string'],
            'additional_client_ids' => ['array'],
            'additional_client_ids.*' => ['string'],
            'end_portal_session' => ['sometimes'],
            'post_logout_redirect_uri' => ['sometimes', 'string'],
        ]);

        $user = $request->user();
        $initiating = $this->clients->find($data['client_id']);
        abort_if($initiating === null, 404, 'Unbekannte Anwendung.');

        $connectedIds = array_column($this->clients->connectedApps($user), 'id');
        // Nur Anbindungen widerrufen, bei denen dieses Konto nachweislich verbunden ist - eine im Formular
        // untergeschobene, fremde Client-Kennung hat damit keine Wirkung.
        $selected = array_values(array_unique([(string) $initiating->getKey(), ...array_intersect($data['additional_client_ids'] ?? [], $connectedIds)]));

        $names = [];
        $services = [];

        foreach ($selected as $clientId) {
            $client = $this->clients->find($clientId);
            if ($client !== null && ! $client->revoked && in_array($clientId, $connectedIds, true)) {
                $uri = $this->clients->settings($client)->frontchannel_logout_uri;

                if (is_string($uri) && $uri !== '') {
                    $services[] = ['name' => (string) $client->name, 'url' => $uri.(str_contains($uri, '?') ? '&' : '?').http_build_query(['iss' => rtrim(url('/'), '/')])];
                }
            }

            $this->clients->revokeUserTokens($user, $clientId);
            $names[] = $client->name ?? $clientId;
        }

        $endPortalSession = $request->boolean('end_portal_session');

        AuditLog::record(AuditEvent::OauthAppRevoked, $user, $user, ['anwendungen' => implode(', ', $names), 'portal_sitzung_beendet' => $endPortalSession]);

        if ($endPortalSession) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $target = (string) ($data['post_logout_redirect_uri'] ?? '');

        if ($services !== []) {
            $next = $this->clients->isAllowedRedirectTarget($target) ? $target : ($endPortalSession ? route('home') : route('account.apps'));

            return view('sso.logout-done', ['services' => $services, 'next' => $next]);
        }

        if ($this->clients->isAllowedRedirectTarget($target)) {
            return redirect()->to($target);
        }

        if ($endPortalSession) {
            return redirect()->route('home');
        }

        return redirect()->route('account.apps')->with('status', 'Abgemeldet bei: '.implode(', ', $names).'.');
    }
}
