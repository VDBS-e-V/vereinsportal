<?php

use App\Modules\Qualifications\Http\Controllers\QualificationController;
use Illuminate\Support\Facades\Route;

/*
 * Qualifikationsverwaltung (VP-01) unter /koordination/qualifikationen.
 * Berechtigungen team.view und team.manage (Support\Capabilities im Modul
 * AccessGovernance) - dieselben wie bei der Einarbeitung der Teamenden,
 * da Qualifikationen zur selben Zuständigkeit gehören.
 */
Route::middleware(['web', 'auth'])->prefix('koordination/qualifikationen')->name('qualifications.')->group(function (): void {
    Route::middleware('can:team.manage')->group(function (): void {
        Route::post('/', [QualificationController::class, 'store'])->name('store');
        Route::put('/{qualification}', [QualificationController::class, 'update'])->whereNumber('qualification')->name('update');
        Route::post('/{qualification}/deaktivieren', [QualificationController::class, 'deactivate'])->whereNumber('qualification')->name('deactivate');
        Route::post('/{qualification}/reaktivieren', [QualificationController::class, 'reactivate'])->whereNumber('qualification')->name('reactivate');

        Route::post('/zuweisen/{user}', [QualificationController::class, 'assign'])->whereNumber('user')->name('assign');
        Route::delete('/entziehen/{assignment}', [QualificationController::class, 'revoke'])->whereNumber('assignment')->name('revoke');
    });

    Route::middleware('can:team.view')->group(function (): void {
        Route::get('/', [QualificationController::class, 'index'])->name('index');
    });
});
