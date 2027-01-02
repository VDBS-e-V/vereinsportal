<?php

namespace App\Modules\WebControl\Http\Middleware;

use App\Modules\Access\Models\User;
use App\Modules\WebControl\Services\WebLocks;
use App\Modules\WebControl\Services\WebSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setzt Wartungsmodus, Anmeldesperren für Rollen sowie Bereichs- und Seitensperren durch (Web Controll).
 *
 * Die Prüfung gilt für jede Anfrage im Web-Stapel, also auch für direkte Adressen. Die Anmeldung bleibt im Wartungsmodus
 * erreichbar, damit die Administration sich anmelden kann; wer kein Recht hat, wird bei der Anmeldung abgewiesen
 * (WebLocks::loginBlockReason).
 */
class EnforceWebLocks
{
    /** Routen, die auch im Wartungsmodus erreichbar bleiben (Anmeldung, Zwei-Faktor, Abmelden). */
    private const MAINTENANCE_ROUTES = ['login', 'login.*', 'logout', 'two-factor.*'];

    public function __construct(private readonly WebLocks $locks, private readonly WebSettings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->locks->flush();

        $user = $request->user() instanceof User ? $request->user() : null;
        $routeName = $request->route()?->getName();

        if ($user !== null && $this->locks->roleBlocked($user) && ! Str::is('logout', (string) $routeName)) {
            return $this->page('web-control.locked', 'Zugriff derzeit gesperrt', 'Die Anmeldung ist für deine Rolle derzeit gesperrt.', 403);
        }

        if ($this->locks->maintenanceBlocks($user) && ! $this->isMaintenanceRoute($routeName)) {
            return $this->page('web-control.maintenance', 'Wartung', $this->settings->maintenanceMessage(), 503);
        }

        $lock = $this->locks->routeLock($routeName, $user);

        if ($lock !== null) {
            $description = $lock === 'area'
                ? 'Dieser Bereich ist derzeit gesperrt. Die Administration kann ihn wieder freigeben.'
                : 'Diese Seite ist derzeit gesperrt. Die Administration kann sie wieder freigeben.';

            return $this->page('web-control.locked', $lock === 'area' ? 'Bereich gesperrt' : 'Seite gesperrt', $description, 403);
        }

        return $next($request);
    }

    private function isMaintenanceRoute(?string $routeName): bool
    {
        return $routeName !== null && Str::is(self::MAINTENANCE_ROUTES, $routeName);
    }

    private function page(string $view, string $title, string $description, int $status): Response
    {
        return response()->view($view, [
            'title' => $title,
            'description' => $description,
        ], $status);
    }
}
