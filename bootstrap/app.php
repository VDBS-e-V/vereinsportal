<?php

use App\Http\Middleware\CleanRichTextInput;
use App\Http\Middleware\VerifyBotGuard;
use App\Modules\Access\Http\Middleware\EnforceTwoFactorSetup;
use App\Modules\Access\Http\Middleware\EnsureSessionVersion;
use App\Modules\WebControl\Http\Middleware\EnforceWebLocks;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

/*
 * Die Middleware-Aliase fuer Administration (administration.access,
 * administration.capability) und Identity (identity.revalidate) sind
 * mit ihren Modulen entfernt worden und kommen zurueck, sobald
 * Access-Governance bzw. Access ihre HTTP-Schicht bekommen. Bis dahin
 * gibt es auch keinen Login, auf den Gaeste umgeleitet werden koennten.
 */
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            require base_path('routes/administration.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Schutz öffentlicher Formulare vor automatisierten Eingaben (siehe App\Support\BotGuard\BotGuard)
        $middleware->alias(['bot.guard' => VerifyBotGuard::class]);

        // Beendet Sitzungen, deren Version nicht mehr zum Konto passt (Passwortwechsel, E-Mail-Wechsel, "alle abmelden")
        $middleware->web(append: [CleanRichTextInput::class, EnsureSessionVersion::class]);

        // Zwei-Faktor-Pflicht für Rollen mit Verwaltungsrechten (siehe TwoFactorPolicy); danach die Sitzungsprüfung
        $middleware->web(append: [EnforceTwoFactorSetup::class]);

        // Wartungsmodus, Anmeldesperren für Rollen, Bereichs- und Seitensperren (Web Controll), zuletzt
        $middleware->web(append: [EnforceWebLocks::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
