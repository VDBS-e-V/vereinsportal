<?php

namespace App\Modules\WebControl\Services;

use App\Modules\Access\Models\User;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Support\Capabilities;
use App\Modules\WebControl\Models\WebLock;
use App\Support\PortalAreas;
use App\Support\PortalNavigation;
use Illuminate\Support\Str;

/**
 * Sperren und Wartung: Wer darf was sehen, und was blockiert den Zugang.
 *
 * Die Administration umgeht Bereichs- und Seitensperren sowie den Wartungsmodus und kann nicht gesperrt werden. Der Dienst
 * wird pro Anfrage einmal geladen (siehe WebControlServiceProvider) und nach Änderungen mit flush() zurückgesetzt.
 */
final class WebLocks
{
    /** @var array{area: list<string>, page: list<string>, role: list<string>}|null */
    private ?array $cache = null;

    /** @var array<int, list<string>> */
    private array $heldRoles = [];

    public function __construct(private readonly WebSettings $settings) {}

    public function flush(): void
    {
        $this->cache = null;
        $this->heldRoles = [];
    }

    /** @return array{area: list<string>, page: list<string>, role: list<string>} */
    private function all(): array
    {
        if ($this->cache === null) {
            $this->cache = ['area' => [], 'page' => [], 'role' => []];

            WebLock::query()->get(['kind', 'key'])->each(function (WebLock $lock): void {
                $this->cache[$lock->kind][] = $lock->key;
            });
        }

        return $this->cache;
    }

    /** @return list<string> */
    public function lockedAreaKeys(): array
    {
        return $this->all()['area'];
    }

    /** @return list<string> */
    public function lockedPageKeys(): array
    {
        return $this->all()['page'];
    }

    /** @return list<string> */
    public function lockedRoleKeys(): array
    {
        return $this->all()['role'];
    }

    public function bypasses(?User $user): bool
    {
        return $user !== null && in_array(RoleKey::Administration->value, $this->heldRoleKeys($user), true);
    }

    public function hidesArea(PortalAreas $area, ?User $user): bool
    {
        return in_array($area->value, $this->lockedAreaKeys(), true) && ! $this->bypasses($user);
    }

    public function hidesPage(string $match, ?User $user): bool
    {
        return in_array($match, $this->lockedPageKeys(), true) && ! $this->bypasses($user);
    }

    /** Warum der Zugriff auf eine Route gesperrt ist: "area", "page" oder null. */
    public function routeLock(?string $routeName, ?User $user): ?string
    {
        if ($routeName === null || $this->bypasses($user)) {
            return null;
        }

        $area = PortalNavigation::areaForRoute($routeName);

        if ($area !== null && in_array($area->value, $this->lockedAreaKeys(), true)) {
            return 'area';
        }

        foreach ($this->lockedPageKeys() as $pattern) {
            if (Str::is($pattern, $routeName)) {
                return 'page';
            }
        }

        return null;
    }

    public function maintenanceBlocks(?User $user): bool
    {
        return $this->settings->maintenanceActive() && ! $this->bypasses($user);
    }

    public function roleBlocked(?User $user): bool
    {
        if ($user === null || $this->bypasses($user)) {
            return false;
        }

        return array_intersect($this->heldRoleKeys($user), $this->lockedRoleKeys()) !== [];
    }

    /** Grund, warum sich dieses Konto nicht anmelden darf (null = darf). */
    public function loginBlockReason(User $user): ?string
    {
        if ($this->maintenanceBlocks($user)) {
            return 'Das Portal ist derzeit im Wartungsmodus. Anmelden können sich nur Personen der Administration.';
        }

        if ($this->roleBlocked($user)) {
            return 'Die Anmeldung ist für deine Rolle derzeit gesperrt. Bitte wenden dich an die Geschäftsstelle.';
        }

        return null;
    }

    /** @return list<string> */
    private function heldRoleKeys(User $user): array
    {
        return $this->heldRoles[$user->id] ??= Capabilities::activeRoleKeys($user);
    }
}
