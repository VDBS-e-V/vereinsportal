<?php

namespace App\Modules\Seminars\Services;

use App\Modules\Access\Models\User;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Support\Capabilities;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Enums\PartnerType;
use App\Modules\Partners\Models\Coordination;
use App\Modules\Partners\Models\Partner;
use Illuminate\Database\Eloquent\Builder;

/**
 * Welche Schulen und Koordinationen ein Nutzer beim Anlegen eines Seminars wählen darf: nur Partnerschulen (aktuell oder früher).
 * Wer nur über eine Koordination angemeldet ist, sieht nur die Schulen der eigenen Koordination. Geschäftsstelle, Administration
 * und Vorstand sehen alle Partnerschulen.
 */
final class SeminarScope
{
    /** Rollen mit Blick auf alle Schulen. */
    private const GLOBAL_ROLES = [RoleKey::Administration, RoleKey::AdministrationStaff, RoleKey::BoardMember];

    /** @return Builder<Partner> */
    public function schools(User $user): Builder
    {
        $query = Partner::query()
            ->where('type', PartnerType::School->value)
            ->whereIn('status', PartnerStatus::collaboratedValues());

        if ($this->restrictedToOwnCoordinations($user)) {
            $query->whereIn('coordination_id', $this->coordinationIds($user));
        }

        return $query;
    }

    /** @return Builder<Coordination> */
    public function coordinations(User $user): Builder
    {
        $query = Coordination::query();

        if ($this->restrictedToOwnCoordinations($user)) {
            $query->whereIn('id', $this->coordinationIds($user));
        }

        return $query;
    }

    public function allows(User $user, Partner $partner): bool
    {
        return $this->schools($user)->whereKey($partner->id)->exists();
    }

    public function restrictedToOwnCoordinations(User $user): bool
    {
        $roles = Capabilities::activeRoleKeys($user);

        if (in_array(RoleKey::Coordination->value, $roles, true) === false) {
            return false;
        }

        return collect(self::GLOBAL_ROLES)->every(fn (RoleKey $role): bool => ! in_array($role->value, $roles, true));
    }

    /** @return list<int> */
    private function coordinationIds(User $user): array
    {
        return Coordination::query()->whereHas('members', fn (Builder $members) => $members->whereKey($user->id))->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }
}
