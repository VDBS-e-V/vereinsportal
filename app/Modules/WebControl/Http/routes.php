<?php

use App\Modules\WebControl\Http\Controllers\AreaLockController;
use App\Modules\WebControl\Http\Controllers\ConnectionController;
use App\Modules\WebControl\Http\Controllers\FooterMenuController;
use App\Modules\WebControl\Http\Controllers\HeaderMenuController;
use App\Modules\WebControl\Http\Controllers\WebControlSettingsController;
use Illuminate\Support\Facades\Route;

/*
 * Web Controll im Bereich Admins: Headers (Menüs im Kopfbereich je Bereich), Bereiche (Bereiche sperren, einzelne Seiten sperren,
 * externe Anbindungen), Footer (Spalten und Links), Einstellungen (Wartungsmodus, Anmeldesperren, Betrieb). Nur Berechtigung web.manage.
 */
Route::middleware(['web', 'auth', 'can:web.manage'])->prefix('admins/web-control')->name('web-control.')->group(function (): void {
    Route::get('/headers', [HeaderMenuController::class, 'index'])->name('headers.index');
    Route::get('/headers/{area}', [HeaderMenuController::class, 'edit'])->name('headers.edit');
    Route::put('/headers/{area}', [HeaderMenuController::class, 'update'])->name('headers.update');

    Route::get('/bereiche', [AreaLockController::class, 'index'])->name('areas.index');
    Route::put('/bereiche', [AreaLockController::class, 'update'])->name('areas.update');
    Route::get('/bereiche/anbindungen/neu', [ConnectionController::class, 'create'])->name('areas.connections.create');
    Route::post('/bereiche/anbindungen', [ConnectionController::class, 'store'])->name('areas.connections.store');
    Route::get('/bereiche/anbindungen/{link}/bearbeiten', [ConnectionController::class, 'edit'])->whereNumber('link')->name('areas.connections.edit');
    Route::put('/bereiche/anbindungen/{link}', [ConnectionController::class, 'update'])->whereNumber('link')->name('areas.connections.update');
    Route::delete('/bereiche/anbindungen/{link}', [ConnectionController::class, 'destroy'])->whereNumber('link')->name('areas.connections.destroy');

    Route::get('/footer', [FooterMenuController::class, 'edit'])->name('footer.edit');
    Route::put('/footer', [FooterMenuController::class, 'update'])->name('footer.update');

    Route::get('/einstellungen', [WebControlSettingsController::class, 'index'])->name('settings');
    Route::put('/einstellungen/wartung', [WebControlSettingsController::class, 'updateMaintenance'])->name('settings.maintenance');
    Route::put('/einstellungen/anmeldesperren', [WebControlSettingsController::class, 'updateLoginLocks'])->name('settings.login-locks');
    Route::post('/einstellungen/testmail', [WebControlSettingsController::class, 'testMail'])->name('settings.test-mail');
});
