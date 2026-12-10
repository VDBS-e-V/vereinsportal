<?php

namespace App\Modules\Sso\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\ProfilePhotos;
use App\Modules\Access\Services\Profiles;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Support\Capabilities;
use App\Modules\Qualifications\Services\Qualifications;
use App\Modules\Sso\Services\OAuthClients;
use App\Modules\Sso\Services\OAuthKeys;
use App\Modules\Sso\Services\OidcClaims;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Öffentliche Schnittstellen für angebundene Systeme: Discovery, Schlüssel, Benutzerangaben, Abmeldung. */
class OidcController extends Controller
{
    public function __construct(private readonly OAuthKeys $keys, private readonly OAuthClients $clients, private readonly OidcClaims $claims, private readonly Qualifications $qualifications) {}

    public function discovery(): JsonResponse
    {
        $issuer = rtrim(url('/'), '/');

        return response()->json([
            'issuer' => $issuer,
            'authorization_endpoint' => $issuer.'/oauth/authorize',
            'token_endpoint' => $issuer.'/oauth/token',
            'userinfo_endpoint' => $issuer.'/oauth/userinfo',
            'jwks_uri' => $issuer.'/oauth/jwks',
            'end_session_endpoint' => $issuer.'/oauth/logout',
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'subject_types_supported' => ['public'],
            'id_token_signing_alg_values_supported' => ['RS256'],
            'scopes_supported' => array_keys(OidcClaims::SCOPES),
            'token_endpoint_auth_methods_supported' => ['client_secret_post', 'client_secret_basic', 'none'],
            'code_challenge_methods_supported' => ['S256'],
            'claims_supported' => ['sub', 'iss', 'aud', 'exp', 'iat', 'auth_time', 'nonce', 'name', 'given_name', 'family_name', 'preferred_username', 'email', 'email_verified', 'roles', 'groups', 'qualifications', 'headline', 'bio', 'picture'],
        ]);
    }

    public function photo(User $user, Profiles $profiles): StreamedResponse
    {
        abort_unless(OidcClaims::usable($user) && $profiles->allowedFor($user), 404);
        abort_unless(filled($user->avatar_path) && isset($profiles->preview($user, true)['photo']), 404);
        abort_unless(Storage::disk(ProfilePhotos::DISK)->exists($user->avatar_path), 404);

        return Storage::disk(ProfilePhotos::DISK)->response($user->avatar_path, null, [
            'Content-Type' => ['png' => 'image/png', 'webp' => 'image/webp'][pathinfo($user->avatar_path, PATHINFO_EXTENSION)] ?? 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function logo(string $client): StreamedResponse
    {
        $model = $this->clients->find($client);
        abort_if($model === null || $model->revoked, 404);

        $path = $this->clients->settings($model)->logo_path;
        abort_unless(is_string($path) && str_starts_with($path, 'sso-logos/') && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Content-Type' => ['png' => 'image/png', 'webp' => 'image/webp'][pathinfo($path, PATHINFO_EXTENSION)] ?? 'image/jpeg',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function jwks(): JsonResponse
    {
        $jwk = $this->keys->jwk();

        return response()->json(['keys' => $jwk ? [$jwk] : []]);
    }

    public function userinfo(Request $request): JsonResponse
    {
        $user = $request->user('api');

        // Erneute Prüfung bei jedem Abruf, nicht nur beim Anmelden (VP-04 laut VEREINSPORTAL_REQUIREMENTS.md):
        // ein entzogene Rolle oder eine Kontosperrung darf nicht erst beim Ablauf des Tokens wirken.
        if (! $user instanceof User || ! $this->hasAllowedToken($user)) {
            return response()->json(['error' => 'invalid_token'], 401, ['WWW-Authenticate' => 'Bearer error="invalid_token"']);
        }

        $scopes = array_values(array_filter(array_keys(OidcClaims::SCOPES), fn (string $scope): bool => $user->tokenCan($scope)));

        return response()->json($this->claims->forUser($user, $scopes))->header('Cache-Control', 'no-store');
    }

    /**
     * Qualifikationskatalog für angebundene Systeme (VP-02 laut VEREINSPORTAL_REQUIREMENTS.md,
     * MethodenMatrix): nur aktive Einträge mit stabiler UUID, unabhängig davon, wer sich gerade
     * anmeldet. Eigener Scope statt Teil der Nutzer-Claims. Verlangt zusätzlich zum Scope eine
     * aktuelle Verwaltungsrolle (administration, coordination, education_coordination) - der
     * Katalog ist kein allgemeiner Nutzer-Claim, sondern für Systeme gedacht, die im Auftrag der
     * Verwaltung abfragen. Keine Freigabe allein über ein Client-Credentials-ähnliches Token ohne
     * gebundenes, aktives und berechtigtes Nutzerkonto.
     */
    public function qualificationsCatalog(Request $request): JsonResponse
    {
        $user = $request->user('api');

        if (! $user instanceof User || ! $this->hasAllowedToken($user)) {
            return response()->json(['error' => 'invalid_token'], 401, ['WWW-Authenticate' => 'Bearer error="invalid_token"']);
        }

        $managementRoles = [RoleKey::Administration->value, RoleKey::Coordination->value, RoleKey::EducationCoordination->value];

        if (! $user->tokenCan('qualifications.catalog.read') || array_intersect($managementRoles, Capabilities::activeRoleKeys($user)) === []) {
            return response()->json(['error' => 'insufficient_scope'], 403, ['WWW-Authenticate' => 'Bearer error="insufficient_scope"']);
        }

        return response()->json(['qualifications' => $this->qualifications->catalog()])->header('Cache-Control', 'no-store');
    }

    private function hasAllowedToken(User $user): bool
    {
        return $user->token() !== null && $this->clients->userStillAllowed($user, (string) $user->token()->client_id);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $ids = DB::table('oauth_access_tokens')->where('user_id', $user->getKey())->pluck('id')->all();

            if ($ids !== []) {
                DB::table('oauth_access_tokens')->whereIn('id', $ids)->update(['revoked' => true]);
                DB::table('oauth_refresh_tokens')->whereIn('access_token_id', $ids)->update(['revoked' => true]);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $target = (string) $request->input('post_logout_redirect_uri', '');

        return redirect()->to($this->clients->isAllowedRedirectTarget($target) ? $target : route('home'));
    }
}
