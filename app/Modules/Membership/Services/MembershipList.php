<?php

namespace App\Modules\Membership\Services;

use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use Illuminate\Database\Eloquent\Builder;

/** Abfrage der Mitgliedschaftsliste (Suche, Status, Sortierung). Liste und Export nutzen dieselbe Abfrage. */
final class MembershipList
{
    /**
     * @param  string  $search  Name, Teil genügt
     * @param  ?string  $status  requested, active, ending, ended, rejected oder null für alle
     * @param  string  $sort  name, requested_on, starts_on, ends_on
     * @param  string  $direction  asc oder desc
     */
    public function query(string $search, ?string $status, string $sort, string $direction): Builder
    {
        $query = Membership::query()
            ->leftJoin('persons', 'persons.id', '=', 'memberships.person_id')
            ->select('memberships.*')
            ->with('person')
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';

                $builder->where(fn (Builder $inner) => $inner
                    ->where('persons.first_name', 'like', $like)->orWhere('persons.last_name', 'like', $like)
                    ->orWhere('memberships.first_name', 'like', $like)->orWhere('memberships.last_name', 'like', $like));
            });

        $this->applyStatusFilter($query, $status);

        return match ($sort) {
            'requested_on' => $query->orderBy('memberships.requested_on', $direction)->orderByRaw('COALESCE(persons.last_name, memberships.last_name)'),
            'starts_on' => $query->orderBy('memberships.starts_on', $direction)->orderByRaw('COALESCE(persons.last_name, memberships.last_name)'),
            'ends_on' => $query->orderByRaw('memberships.ends_on IS NULL')->orderBy('memberships.ends_on', $direction),
            default => $query->orderByRaw('COALESCE(persons.last_name, memberships.last_name) '.$direction)->orderByRaw('COALESCE(persons.first_name, memberships.first_name) '.$direction)->orderBy('memberships.id'),
        };
    }

    public function applyStatusFilter(Builder $query, ?string $status): Builder
    {
        $today = today();

        return match ($status) {
            'requested' => $query->where('memberships.status', MembershipStatus::Requested->value),
            'active' => $query->where('memberships.status', MembershipStatus::Active->value)->where(fn (Builder $end) => $end->whereNull('memberships.ends_on')->orWhere('memberships.ends_on', '>=', $today)),
            'ending' => $query->where('memberships.status', MembershipStatus::Active->value)->where('memberships.ends_on', '>=', $today),
            'ended' => $query->where(fn (Builder $ended) => $ended
                ->where('memberships.status', MembershipStatus::Ended->value)
                ->orWhere(fn (Builder $past) => $past->where('memberships.status', MembershipStatus::Active->value)->where('memberships.ends_on', '<', $today))),
            'rejected' => $query->where('memberships.status', MembershipStatus::Rejected->value),
            default => $query,
        };
    }
}
