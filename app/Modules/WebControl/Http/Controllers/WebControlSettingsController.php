<?php

namespace App\Modules\WebControl\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Models\User;
use App\Modules\Audit\Enums\AuditEvent;
use App\Modules\Audit\Support\AuditLog;
use App\Modules\System\Services\SystemSettings;
use App\Modules\System\Support\Redactor;
use App\Modules\WebControl\Http\Requests\LoginLockRequest;
use App\Modules\WebControl\Http\Requests\MaintenanceRequest;
use App\Modules\WebControl\Models\WebLock;
use App\Modules\WebControl\Services\WebLocks;
use App\Modules\WebControl\Services\WebSettings;
use App\Modules\WebControl\Support\LockCatalog;
use App\Modules\WebControl\Support\WebAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Einstellungen von Web Controll: Wartungsmodus, Anmeldesperren für Rollen, Betriebswerte zum Nachlesen und eine Testmail.
 * Die Betriebswerte stammen aus der .env und werden hier nur angezeigt; das Portal schreibt die .env nicht.
 */
class WebControlSettingsController extends Controller
{
    public function __construct(
        private readonly WebSettings $settings,
        private readonly WebLocks $locks,
        private readonly SystemSettings $systemSettings,
    ) {}

    public function index(Request $request): View
    {
        return view('web-control.settings', [
            'maintenanceActive' => $this->settings->maintenanceActive(),
            'maintenanceMessage' => (string) $this->settings->get(WebSettings::MAINTENANCE_MESSAGE, ''),
            'defaultMaintenanceMessage' => WebSettings::DEFAULT_MAINTENANCE_MESSAGE,
            'roles' => LockCatalog::roles(),
            'lockedRoles' => $this->locks->lockedRoleKeys(),
            'groups' => $this->systemSettings->groups(),
            'mailer' => (string) config('mail.default'),
            'ownEmail' => (string) $request->user()?->email,
        ]);
    }

    public function updateMaintenance(MaintenanceRequest $request): RedirectResponse
    {
        $active = $request->boolean('active');

        $this->settings->put(WebSettings::MAINTENANCE_ACTIVE, $active ? '1' : '0');
        $this->settings->put(WebSettings::MAINTENANCE_MESSAGE, trim((string) $request->validated('message')));

        WebAudit::changed($request->user(), 'Wartungsmodus', $active ? 'eingeschaltet' : 'ausgeschaltet');

        return redirect()->route('web-control.settings')->with('success', $active
            ? 'Der Wartungsmodus ist eingeschaltet. Anmelden können sich nur noch Personen der Administration.'
            : 'Der Wartungsmodus ist ausgeschaltet.');
    }

    public function updateLoginLocks(LoginLockRequest $request): RedirectResponse
    {
        $roles = $request->lockedRoles();

        WebLock::query()->where('kind', WebLock::KIND_ROLE)->whereNotIn('key', $roles)->delete();

        foreach ($roles as $role) {
            WebLock::query()->firstOrCreate(['kind' => WebLock::KIND_ROLE, 'key' => $role], ['locked_by' => $request->user()?->id]);
        }

        $labels = array_values(array_intersect_key(LockCatalog::roles(), array_flip($roles)));
        WebAudit::changed($request->user(), 'Anmeldesperren', $labels === [] ? 'aufgehoben' : 'geändert', $labels === [] ? null : implode(', ', $labels));

        return redirect()->route('web-control.settings')->with('success', 'Die Anmeldesperren wurden gespeichert.');
    }

    public function testMail(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $key = 'web-control-testmail:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages(['to' => 'Zu viele Testmails. Bitte warten Sie eine Minute.']);
        }

        RateLimiter::hit($key, 60);

        $data = $request->validate(['to' => ['required', 'email', 'max:190']], ['to.required' => 'Bitte gib eine Empfängeradresse ein.', 'to.email' => 'Bitte gib eine gültige E-Mail-Adresse ein.']);

        try {
            Mail::raw("Dies ist eine Testmail des VDBS Portals.\nSie wurde aus Web Controll ausgelöst. Wenn du sie lesen, funktioniert der E-Mail-Versand.", function ($message) use ($data): void {
                $message->to($data['to'])->subject('Testmail VDBS Portal');
            });
        } catch (Throwable $exception) {
            AuditLog::record(AuditEvent::SystemTaskRun, $user, null, ['aufgabe' => 'Testmail', 'ergebnis' => 'fehlgeschlagen']);

            return redirect()->route('web-control.settings')->with('error', 'Der Versand ist fehlgeschlagen: '.Redactor::clean($exception->getMessage(), 300));
        }

        AuditLog::record(AuditEvent::SystemTaskRun, $user, null, ['aufgabe' => 'Testmail', 'ergebnis' => 'erfolgreich']);

        $note = in_array((string) config('mail.default'), ['log', 'array'], true) ? ' Der Treiber „'.config('mail.default').'“ stellt nichts zu, die Mail steht nur im Protokoll.' : '';

        return redirect()->route('web-control.settings')->with('success', 'Die Testmail wurde an '.$data['to'].' übergeben.'.$note);
    }
}
