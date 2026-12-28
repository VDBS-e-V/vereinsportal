<?php

use App\Modules\Partners\Http\Controllers\CoordinationController;
use App\Modules\Partners\Http\Controllers\PartnerController;
use Illuminate\Support\Facades\Route;

/*
 * Schulen als Partner unter /koordination/schulen (Bereich Koordination). Berechtigungen partners.view und partners.manage
 * (Support\Capabilities im Modul AccessGovernance): Koordination, Geschäftsstelle und Vorstand.
 */
Route::middleware(['web', 'auth'])->prefix('koordination/schulen')->name('partners.')->group(function (): void {
    Route::middleware('can:partners.manage')->group(function (): void {
        Route::get('/neu', [PartnerController::class, 'create'])->name('create');
        Route::post('/', [PartnerController::class, 'store'])->name('store');

        Route::get('/import', [PartnerController::class, 'importForm'])->name('import');
        Route::get('/import/vorlage', [PartnerController::class, 'importTemplate'])->name('import.template');
        Route::post('/import', [PartnerController::class, 'import'])->middleware('throttle:10,10')->name('import.store');

        Route::post('/{partner}/kontakte/{contact}/konto', [PartnerController::class, 'inviteAccount'])->whereNumber(['partner', 'contact'])->middleware('throttle:20,10')->name('contacts.account');
        Route::post('/{partner}/konten/{account}/sperren', [PartnerController::class, 'toggleAccount'])->whereNumber(['partner', 'account'])->middleware('throttle:20,10')->name('accounts.toggle');
        Route::post('/{partner}/konten/{account}/einladung', [PartnerController::class, 'resendAccountInvitation'])->whereNumber(['partner', 'account'])->middleware('throttle:20,10')->name('accounts.resend');

        Route::get('/{partner}/bearbeiten', [PartnerController::class, 'edit'])->whereNumber('partner')->name('edit');
        Route::put('/{partner}', [PartnerController::class, 'update'])->whereNumber('partner')->name('update');
        Route::patch('/{partner}/status', [PartnerController::class, 'status'])->whereNumber('partner')->name('status');
        Route::post('/{partner}/koordination/nachricht', [PartnerController::class, 'messageCoordination'])->whereNumber('partner')->middleware('throttle:10,10')->name('coordination.message');
        Route::delete('/{partner}', [PartnerController::class, 'destroy'])->whereNumber('partner')->name('destroy');
    });

    Route::middleware('can:partners.view')->group(function (): void {
        Route::get('/', [PartnerController::class, 'index'])->name('index');
        Route::get('/export', [PartnerController::class, 'export'])->name('export');
        Route::get('/{partner}', [PartnerController::class, 'show'])->whereNumber('partner')->name('show');
    });
});

/*
 * Koordinationen (Teams, fest an Schulen gebunden) unter /koordination/koordinationen. Ansicht, Anlegen und Pflege: coordinations.manage (Geschäftsstelle, Vorstand).
 */
Route::middleware(['web', 'auth'])->prefix('koordination/koordinationen')->name('coordinations.')->group(function (): void {
    Route::middleware('can:coordinations.manage')->group(function (): void {
        Route::get('/neu', [CoordinationController::class, 'create'])->name('create');
        Route::post('/', [CoordinationController::class, 'store'])->name('store');
        Route::get('/{coordination}/bearbeiten', [CoordinationController::class, 'edit'])->whereNumber('coordination')->name('edit');
        Route::put('/{coordination}', [CoordinationController::class, 'update'])->whereNumber('coordination')->name('update');
        Route::get('/', [CoordinationController::class, 'index'])->name('index');
    });

});
