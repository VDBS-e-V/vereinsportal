<?php

use App\Modules\Access\Models\User;
use App\Modules\AccessGovernance\Enums\RoleAssignmentSource;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Models\Role;
use App\Modules\AccessGovernance\Models\RoleAssignment;
use App\Modules\Audit\Models\AuditEntry;
use App\Modules\People\Models\Person;
use App\Modules\Qualifications\Models\Qualification;
use App\Modules\Qualifications\Models\QualificationAssignment;
use App\Modules\Qualifications\Services\Qualifications;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);
});

function qfUser(?RoleKey $role = null): User
{
    $person = Person::factory()->create();
    $user = User::factory()->create(['person_id' => $person->id, 'email' => $person->email]);

    if ($role !== null) {
        RoleAssignment::query()->create([
            'user_id' => $user->id,
            'role_id' => Role::query()->where('key', $role->value)->value('id'),
            'source' => RoleAssignmentSource::Manual,
            'starts_at' => now()->subMinute(),
        ]);
    }

    return $user;
}

it('lets a coordination account create a qualification with a stable UUID', function () {
    $actor = qfUser(RoleKey::Coordination);

    $this->actingAs($actor)->post(route('qualifications.store'), ['name' => 'Erste Hilfe', 'description' => 'Aktueller Erste-Hilfe-Kurs'])
        ->assertRedirect(route('qualifications.index'))
        ->assertSessionHasNoErrors();

    $qualification = Qualification::query()->where('name', 'Erste Hilfe')->firstOrFail();

    expect($qualification->uuid)->not->toBeEmpty()->and($qualification->active)->toBeTrue();

    $uuidBefore = $qualification->uuid;

    $this->actingAs($actor)->put(route('qualifications.update', $qualification), ['name' => 'Erste Hilfe (aufgefrischt)'])->assertRedirect();

    expect($qualification->refresh()->uuid)->toBe($uuidBefore);
});

it('refuses qualification management without the team.manage capability', function () {
    $qualification = Qualification::query()->create(['name' => 'Moderation', 'active' => true]);

    // Rolle Teamende selbst darf nicht verwalten, nur ansehen.
    $this->actingAs(qfUser(RoleKey::Team))->post(route('qualifications.store'), ['name' => 'Neu'])->assertForbidden();
    $this->actingAs(qfUser(RoleKey::Team))->post(route('qualifications.deactivate', $qualification))->assertForbidden();
    $this->actingAs(qfUser(null))->get(route('qualifications.index'))->assertForbidden();
});

it('assigns and revokes a qualification, keeping roles untouched and logging both in the audit trail', function () {
    $actor = qfUser(RoleKey::Coordination);
    $team = qfUser(RoleKey::Team);
    $qualification = Qualification::query()->create(['name' => 'Moderation', 'active' => true]);

    $rolesBefore = $team->activeRoleAssignments()->pluck('role_id')->all();

    $this->actingAs($actor)->post(route('qualifications.assign', $team), ['qualification_id' => $qualification->id])
        ->assertRedirect(route('team-onboarding.show', $team))
        ->assertSessionHasNoErrors();

    $assignment = QualificationAssignment::query()->where('user_id', $team->id)->where('qualification_id', $qualification->id)->firstOrFail();

    expect($assignment->isActive())->toBeTrue()
        ->and($team->activeQualificationAssignments()->count())->toBe(1)
        ->and($team->activeRoleAssignments()->pluck('role_id')->all())->toBe($rolesBefore);

    expect(AuditEntry::query()->where('event', 'qualification.assigned')->where('subject_id', $team->id)->exists())->toBeTrue();

    // Profilseite zeigt Qualifikation, Vergabedatum und vergebende Person, ohne Fehler.
    $this->actingAs($actor)->get(route('team-onboarding.show', $team))->assertOk()->assertSee('Moderation')->assertSee($assignment->granted_at->format('d.m.Y'));

    $this->actingAs($actor)->delete(route('qualifications.revoke', $assignment))
        ->assertRedirect(route('team-onboarding.show', $team));

    expect($assignment->refresh()->isActive())->toBeFalse()
        ->and($team->activeQualificationAssignments()->count())->toBe(0);

    expect(AuditEntry::query()->where('event', 'qualification.revoked')->where('subject_id', $team->id)->exists())->toBeTrue();
});

it('refuses a second active assignment of the same qualification and a deactivated qualification', function () {
    $actor = qfUser(RoleKey::Coordination);
    $team = qfUser(RoleKey::Team);
    $qualification = Qualification::query()->create(['name' => 'Moderation', 'active' => true]);

    $this->actingAs($actor)->post(route('qualifications.assign', $team), ['qualification_id' => $qualification->id])->assertRedirect();

    // Doppelte Zuweisung: keine zweite Zeile, nur ein Hinweis - kein Serverfehler.
    $this->actingAs($actor)->post(route('qualifications.assign', $team), ['qualification_id' => $qualification->id])
        ->assertRedirect(route('team-onboarding.show', $team))
        ->assertSessionHas('warning');

    expect(QualificationAssignment::query()->where('user_id', $team->id)->count())->toBe(1);

    $qualification->forceFill(['active' => false])->save();
    $other = qfUser(RoleKey::Team);

    $this->actingAs($actor)->post(route('qualifications.assign', $other), ['qualification_id' => $qualification->id])
        ->assertRedirect(route('team-onboarding.show', $other))
        ->assertSessionHas('warning');

    expect(QualificationAssignment::query()->where('user_id', $other->id)->count())->toBe(0);
});

it('shows the catalog service only active, stable entries for a future OIDC claim', function () {
    $active = Qualification::query()->create(['name' => 'Aktiv', 'active' => true]);
    Qualification::query()->create(['name' => 'Inaktiv', 'active' => false]);

    $catalog = app(Qualifications::class)->catalog();

    expect($catalog)->toHaveCount(1)
        ->and($catalog[0]['id'])->toBe((string) $active->uuid)
        ->and($catalog[0]['name'])->toBe('Aktiv');
});
