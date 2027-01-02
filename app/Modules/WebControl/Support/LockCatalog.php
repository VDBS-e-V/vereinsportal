<?php

namespace App\Modules\WebControl\Support;

use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Support\PortalAreas;
use App\Support\PortalNavigation;

/**
 * Was sich sperren lässt: Bereiche (ohne Start, Konto und Admins), Seiten dieser Bereiche (ohne Web Controll selbst) und
 * Rollen (ohne Administration). Die Schlüssel sind die Werte aus dem Bereichskatalog bzw. das Routenmuster der Seite.
 */
final class LockCatalog
{
    private const EXCLUDED_AREAS = [PortalAreas::Start, PortalAreas::Konto, PortalAreas::Admins];

    /** @return array<string, string> Bereichswert => Bezeichnung */
    public static function areas(): array
    {
        $areas = [];

        foreach (PortalAreas::cases() as $area) {
            if (! in_array($area, self::EXCLUDED_AREAS, true)) {
                $areas[$area->value] = $area->label();
            }
        }

        return $areas;
    }

    /** @return array<string, array{key: string, label: string, area: string}> Routenmuster => Seite */
    public static function pages(): array
    {
        $pages = [];

        foreach (PortalAreas::cases() as $area) {
            if (in_array($area, self::EXCLUDED_AREAS, true)) {
                continue;
            }

            self::collect(PortalNavigation::catalog()[$area->value]['pages'], $area->label(), $pages);
        }

        return $pages;
    }

    /** @return array<string, string> Rollenschlüssel => Bezeichnung */
    public static function roles(): array
    {
        $roles = [];

        foreach (RoleKey::cases() as $role) {
            if (! in_array($role, [RoleKey::Guest, RoleKey::Administration], true)) {
                $roles[$role->value] = $role->label();
            }
        }

        return $roles;
    }

    /** @param  list<array<string, mixed>>  $pages */
    private static function collect(array $pages, string $area, array &$result): void
    {
        foreach ($pages as $page) {
            if (! empty($page['children'])) {
                self::collect($page['children'], $area, $result);
            }

            if (empty($page['group']) && isset($page['match']) && ! str_starts_with((string) $page['match'], 'web-control.')) {
                $result[$page['match']] = ['key' => $page['match'], 'label' => $page['label'], 'area' => $area];
            }
        }
    }
}
