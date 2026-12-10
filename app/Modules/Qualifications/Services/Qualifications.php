<?php

namespace App\Modules\Qualifications\Services;

use App\Modules\Access\Models\User;
use App\Modules\Audit\Enums\AuditEvent;
use App\Modules\Audit\Support\AuditLog;
use App\Modules\Qualifications\Models\Qualification;
use App\Modules\Qualifications\Models\QualificationAssignment;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Modul: Qualifications (VP-01). Anlegen/Pflegen der Qualifikationsliste
 * sowie Zuweisen/Entziehen an Konten. Qualifikationen sind weder Rollen
 * noch Inhaltsrechte und werden nie gelöscht, nur deaktiviert bzw. entzogen
 * (Nachvollziehbarkeit, UUID bleibt stabil).
 */
final class Qualifications
{
    /** @param  array{name: string, description?: string|null}  $data */
    public function create(array $data, User $by): Qualification
    {
        $qualification = Qualification::query()->create([
            'name' => trim($data['name']),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'active' => true,
        ]);

        AuditLog::record(AuditEvent::QualificationCreated, $by, $qualification, ['name' => $qualification->name]);

        return $qualification;
    }

    /** @param  array{name: string, description?: string|null}  $data */
    public function update(Qualification $qualification, array $data, User $by): void
    {
        $qualification->forceFill([
            'name' => trim($data['name']),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
        ])->save();

        AuditLog::record(AuditEvent::QualificationUpdated, $by, $qualification, ['name' => $qualification->name]);
    }

    public function deactivate(Qualification $qualification, User $by): void
    {
        $qualification->forceFill(['active' => false])->save();

        AuditLog::record(AuditEvent::QualificationDeactivated, $by, $qualification, ['name' => $qualification->name]);
    }

    public function reactivate(Qualification $qualification, User $by): void
    {
        $qualification->forceFill(['active' => true])->save();

        AuditLog::record(AuditEvent::QualificationReactivated, $by, $qualification, ['name' => $qualification->name]);
    }

    /** @throws DomainException Wenn die Qualifikation bereits (aktiv) zugewiesen oder nicht mehr aktiv ist. */
    public function assign(User $user, Qualification $qualification, User $by): QualificationAssignment
    {
        if (! $qualification->active) {
            throw new DomainException('Diese Qualifikation ist deaktiviert und kann nicht mehr zugewiesen werden.');
        }

        $alreadyActive = $user->activeQualificationAssignments()->where('qualification_id', $qualification->id)->exists();

        if ($alreadyActive) {
            throw new DomainException('Der Nutzer hat diese Qualifikation bereits.');
        }

        $assignment = $user->qualificationAssignments()->create([
            'qualification_id' => $qualification->id,
            'granted_at' => now(),
            'granted_by_user_id' => $by->id,
        ]);

        AuditLog::record(AuditEvent::QualificationAssigned, $by, $assignment, ['qualifikation' => $qualification->name]);

        return $assignment;
    }

    public function revoke(QualificationAssignment $assignment, User $by): void
    {
        if (! $assignment->isActive()) {
            return;
        }

        $assignment->forceFill(['revoked_at' => now(), 'revoked_by_user_id' => $by->id])->save();

        AuditLog::record(AuditEvent::QualificationRevoked, $by, $assignment, ['qualifikation' => $assignment->qualification?->name]);
    }

    /**
     * Qualifikationskatalog für Discovery/API (VP-02): stabile Kennung und Name, nur aktive Einträge.
     *
     * @return list<array{id: string, name: string}>
     */
    public function catalog(): array
    {
        return Qualification::query()->active()->orderBy('name')->get(['uuid', 'name'])
            ->map(fn (Qualification $qualification): array => ['id' => (string) $qualification->uuid, 'name' => $qualification->name])
            ->all();
    }

    /**
     * Aktive Qualifikationen eines Kontos für den OIDC-Claim (VP-02): stabile Kennung und Name.
     *
     * @return list<array{id: string, name: string}>
     */
    public function forUser(User $user): array
    {
        /** @var Collection<int, QualificationAssignment> $assignments */
        $assignments = $user->activeQualificationAssignments()->with('qualification')->get();

        return $assignments
            ->map(fn (QualificationAssignment $assignment): ?Qualification => $assignment->qualification)
            ->filter(fn (?Qualification $qualification): bool => $qualification instanceof Qualification && $qualification->active)
            ->map(fn (Qualification $qualification): array => ['id' => (string) $qualification->uuid, 'name' => $qualification->name])
            ->values()
            ->all();
    }

    public function isValidUuid(string $value): bool
    {
        return Str::isUuid($value);
    }
}
