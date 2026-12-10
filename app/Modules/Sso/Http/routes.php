<?php

use App\Modules\Sso\Http\Controllers\ConnectedAppController;
use App\Modules\Sso\Http\Controllers\OAuthClientController;
use App\Modules\Sso\Http\Controllers\OidcController;
use App\Modules\Sso\Http\Controllers\SelectiveLogoutController;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

/*
 * Anbindungen im Bereich Admins (oauth.manage, nur Administration): Clients für Nextcloud, Moodle und andere Systeme sowie die Anmeldeschlüssel.
 */
Route::middleware(['web', 'auth', 'can:oauth.manage'])->prefix('admins/anbindungen')->name('admin.oauth.')->group(function (): void {
    Route::get('/', [OAuthClientController::class, 'index'])->name('index');
    Route::get('/neu', [OAuthClientController::class, 'create'])->name('create');
    Route::post('/', [OAuthClientController::class, 'store'])->middleware('throttle:20,10')->name('store');
    Route::post('/schluessel', [OAuthClientController::class, 'createKeys'])->name('keys.create');
    Route::post('/schluessel/erneuern', [OAuthClientController::class, 'renewKeys'])->middleware('throttle:5,10')->name('keys.renew');
    Route::get('/{client}', [OAuthClientController::class, 'show'])->where('client', '[A-Za-z0-9\-]+')->name('show');
    Route::get('/{client}/bearbeiten', [OAuthClientController::class, 'edit'])->where('client', '[A-Za-z0-9\-]+')->name('edit');
    Route::put('/{client}', [OAuthClientController::class, 'update'])->where('client', '[A-Za-z0-9\-]+')->name('update');
    Route::post('/{client}/geheimnis', [OAuthClientController::class, 'renewSecret'])->where('client', '[A-Za-z0-9\-]+')->middleware('throttle:5,10')->name('secret');
    Route::post('/{client}/sperren', [OAuthClientController::class, 'block'])->where('client', '[A-Za-z0-9\-]+')->name('block');
    Route::delete('/{client}', [OAuthClientController::class, 'destroy'])->where('client', '[A-Za-z0-9\-]+')->middleware('throttle:5,10')->name('destroy');
});

/*
 * Schnittstellen für angebundene Systeme (öffentlich bzw. mit Bearer-Token): OpenID-Connect-Discovery, Schlüsselliste, Benutzerangaben und Abmeldung.
 */
Route::get('/.well-known/openid-configuration', [OidcController::class, 'discovery'])->middleware('throttle:120,1')->name('oidc.discovery');
Route::get('/oauth/logo/{client}', [OidcController::class, 'logo'])->where('client', '[A-Za-z0-9\\-]+')->middleware('throttle:120,1')->name('oidc.logo');
Route::get('/oauth/jwks', [OidcController::class, 'jwks'])->middleware('throttle:120,1')->name('oidc.jwks');
Route::get('/oauth/photo/{user}', [OidcController::class, 'photo'])->whereNumber('user')->middleware([SubstituteBindings::class, 'signed', 'throttle:60,1'])->name('oidc.photo');
// Kein auth:api hier (VP-05): Laravels Standard-Middleware-Priorität (Illuminate\Foundation\Http\Kernel::
// $middlewarePriority) ordnet AuthenticatesRequests IMMER vor ThrottleRequests ein, unabhängig von der
// hier angegebenen Reihenfolge - Anfragen mit fehlendem/ungültigem Bearer-Token würden sonst weiterhin am
// Limiter vorbeilaufen. OidcController::userinfo() prüft $request->user('api') bereits selbst und
// beantwortet ein fehlendes/ungültiges Token mit demselben 401 wie zuvor die Middleware.
Route::match(['get', 'post'], '/oauth/userinfo', [OidcController::class, 'userinfo'])->middleware('throttle:oidc-userinfo')->name('oidc.userinfo');
// Pfad laut Entwicklungsauftrag (VEREINSPORTAL_REQUIREMENTS.md, VP-02), bewusst nicht im sonst üblichen deutschsprachigen Pfadstil dieses Moduls.
Route::get('/api/v1/qualifications', [OidcController::class, 'qualificationsCatalog'])->middleware(['auth:api', 'throttle:120,1'])->name('oidc.qualifications.catalog');
Route::get('/oauth/logout', [OidcController::class, 'logout'])->middleware(['web', 'throttle:30,1'])->name('oidc.logout');

// Konto: verbundene Anwendungen ansehen und widerrufen (jedes angemeldete Konto).
Route::middleware(['web', 'auth'])->prefix('konto/anwendungen')->group(function (): void {
    Route::get('/', [ConnectedAppController::class, 'index'])->name('account.apps');
    Route::delete('/{client}', [ConnectedAppController::class, 'destroy'])->where('client', '[A-Za-z0-9\-]+')->name('account.apps.destroy');

    // Zentrale selektive Abmeldung (VP-03): von einer angebundenen Anwendung (z. B. MethodenMatrix) angesteuert,
    // mit ihrer Client-Kennung vorausgewählt; POST mit CSRF-Schutz des Web-Guards, kein zustandsändernder GET.
    Route::get('/abmelden', [SelectiveLogoutController::class, 'show'])->name('account.apps.logout.show');
    Route::post('/abmelden', [SelectiveLogoutController::class, 'store'])->middleware('throttle:20,1')->name('account.apps.logout.store');
});
