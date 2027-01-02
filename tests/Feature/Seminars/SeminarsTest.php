<?php

use App\Modules\Access\Models\User;
use App\Modules\AccessGovernance\Enums\RoleAssignmentSource;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Models\Role;
use App\Modules\AccessGovernance\Models\RoleAssignment;
use App\Modules\Audit\Models\AuditEntry;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Coordination;
use App\Modules\Partners\Models\Partner;
use App\Modules\People\Models\Person;
use App\Modules\Seminars\Enums\SeminarEventType;
use App\Modules\Seminars\Enums\SeminarStatus;
use App\Modules\Seminars\Enums\SeminarType;
use App\Modules\Seminars\Models\Seminar;
use App\Modules\Seminars\Services\SeminarAdministration;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);
});

function smUser(?RoleKey $role = null): User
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

function smForm(Partner $partner, array $overrides = []): array
{
    return $overrides + ['title' => 'SV-Tage Herbst', 'type' => 'sv_days', 'partner_id' => $partner->id, 'grade_level' => 'Klasse 7 bis 10', 'expected_participants' => '45', 'notes' => 'Erstes Gespräch im Mai'];
}

/** Koordinationsnutzer, der einer Koordination angehört (nur deren Schulen sind wählbar). */
function smCoordinator(): User
{
    $user = smUser(RoleKey::Coordination);
    Coordination::factory()->create()->members()->attach($user);

    return $user;
}

/** Partnerschule der Koordination des Nutzers, aktiv. */
function smSchool(User $coordinator, array $attributes = []): Partner
{
    $coordination = Coordination::query()->whereHas('members', fn ($members) => $members->whereKey($coordinator->id))->firstOrFail();

    return Partner::factory()->create($attributes + ['coordination_id' => $coordination->id, 'status' => PartnerStatus::Active]);
}

function smSession(Seminar $seminar): void
{
    app(SeminarAdministration::class)->addSession($seminar, ['date' => now()->addMonth()->toDateString(), 'start' => '09:00', 'end' => '15:00'], smUser(RoleKey::Coordination));
}

// ---------- Zugang und Navigation ----------

it('sends guests to the login and forbids administration and members', function () {
    $seminar = Seminar::factory()->create();

    $this->get(route('seminars.index'))->assertRedirect(route('login'));

    foreach ([RoleKey::Administration, RoleKey::Member, RoleKey::Team] as $role) {
        $this->actingAs(smUser($role))->get(route('seminars.index'))->assertForbidden();
        $this->actingAs(smUser($role))->get(route('seminars.show', $seminar))->assertForbidden();
    }
});

it('lets coordination, staff and board work with seminars', function () {
    foreach ([RoleKey::Coordination, RoleKey::AdministrationStaff, RoleKey::BoardMember] as $role) {
        $this->actingAs(smUser($role))->get(route('seminars.index'))->assertOk();
        $this->actingAs(smUser($role))->get(route('seminars.create'))->assertOk();
    }
});

it('shows the seminar pages in the area Koordination', function () {
    $this->actingAs(smUser(RoleKey::Coordination))->get(route('seminars.index'))
        ->assertOk()->assertSee('Seminare')->assertSee('Seminar anlegen');
});

// ---------- Anlegen und Bearbeiten ----------

it('creates a seminar for a school with the creator and a history entry', function () {
    $coordinator = smCoordinator();
    $partner = smSchool($coordinator, ['name' => 'Anne-Frank-Schule']);

    $this->actingAs($coordinator)->post(route('seminars.store'), smForm($partner))->assertSessionHasNoErrors();

    $seminar = Seminar::query()->firstOrFail();
    expect($seminar->title)->toBe('SV-Tage Herbst')
        ->and($seminar->status)->toBe(SeminarStatus::Request)
        ->and($seminar->partner_id)->toBe($partner->id)
        ->and($seminar->expected_participants)->toBe(45)
        ->and($seminar->created_by_user_id)->toBe($coordinator->id)
        ->and($seminar->events()->first()->type)->toBe(SeminarEventType::Created);

    $entry = AuditEntry::query()->where('event', 'seminar.created')->firstOrFail();
    expect($entry->subject_type)->toBe('seminar')->and($entry->subject_id)->toBe($seminar->id);

    $this->get(route('seminars.show', $seminar))->assertOk()->assertSee('SV-Tage Herbst')->assertSee('Anne-Frank-Schule')->assertSee('Anfrage');
});

it('preselects the school from the school page link', function () {
    $coordinator = smCoordinator();
    $partner = smSchool($coordinator, ['name' => 'Vorauswahlschule']);

    $this->actingAs($coordinator)->get(route('seminars.create', ['schule' => $partner->id]))
        ->assertOk()->assertSee('<option value="'.$partner->id.'" selected>', false);

    $this->get(route('partners.show', $partner))->assertSee(route('seminars.create', ['schule' => $partner->id]), false);
});

it('validates the seminar form', function () {
    $this->actingAs(smUser(RoleKey::Coordination));
    $partner = Partner::factory()->create();

    $this->post(route('seminars.store'), [])->assertSessionHasErrors(['title', 'type', 'partner_id']);
    $this->post(route('seminars.store'), smForm($partner, ['type' => 'weg']))->assertSessionHasErrors('type');
    $this->post(route('seminars.store'), smForm($partner, ['partner_id' => 9999]))->assertSessionHasErrors('partner_id');
    $this->post(route('seminars.store'), smForm($partner, ['expected_participants' => 'viele']))->assertSessionHasErrors('expected_participants');
    $this->post(route('seminars.store'), smForm($partner, ['expected_participants' => '0']))->assertSessionHasErrors('expected_participants');

    expect(Seminar::query()->count())->toBe(0);
});

it('edits a seminar and records only the changed field names', function () {
    $coordinator = smCoordinator();
    $partner = smSchool($coordinator);
    $seminar = Seminar::factory()->create(['partner_id' => $partner->id, 'title' => 'Alt', 'type' => 'sv_days']);

    $this->actingAs($coordinator)->get(route('seminars.edit', $seminar))->assertOk()->assertSee('Alt');
    $this->put(route('seminars.edit.step', [$seminar, 1]), smForm($partner, ['title' => 'Neu', 'type' => 'coaching']))->assertSessionHasNoErrors();

    $fresh = $seminar->fresh();
    expect($fresh->title)->toBe('Neu')->and($fresh->type->value)->toBe('coaching');

    $entry = AuditEntry::query()->where('event', 'seminar.updated')->firstOrFail();
    expect($entry->context['felder'])->toContain('title')->toContain('type')->not->toContain('notes_text');

    $count = AuditEntry::query()->where('event', 'seminar.updated')->count();
    $this->put(route('seminars.edit.step', [$seminar, 1]), smForm($partner, ['title' => 'Neu', 'type' => 'coaching']));
    expect(AuditEntry::query()->where('event', 'seminar.updated')->count())->toBe($count);
});

it('deletes only requests and cancelled seminars', function () {
    $this->actingAs(smUser(RoleKey::Coordination));
    $request = Seminar::factory()->create();
    $planning = Seminar::factory()->create(['status' => SeminarStatus::Planning]);

    $this->delete(route('seminars.destroy', $planning))->assertRedirect(route('seminars.show', $planning))->assertSessionHas('warning');
    expect(Seminar::query()->whereKey($planning->id)->exists())->toBeTrue();

    $this->delete(route('seminars.destroy', $request))->assertRedirect(route('seminars.index'));
    expect(Seminar::query()->whereKey($request->id)->exists())->toBeFalse()
        ->and(AuditEntry::query()->where('event', 'seminar.deleted')->count())->toBe(1);
});

it('does not delete a school that still has seminars', function () {
    $partner = Partner::factory()->create(['name' => 'Schule mit Seminar']);
    Seminar::factory()->create(['partner_id' => $partner->id]);

    $this->actingAs(smUser(RoleKey::Coordination))->delete(route('partners.destroy', $partner))->assertRedirect(route('partners.show', $partner))->assertSessionHas('warning');

    expect(Partner::query()->whereKey($partner->id)->exists())->toBeTrue();
});

// ---------- Liste ----------

it('lists seminars with stats, search and filters', function () {
    $coordinator = smUser(RoleKey::Coordination);
    $a = Partner::factory()->create(['name' => 'Berliner Schule', 'city' => 'Berlin']);
    $b = Partner::factory()->create(['name' => 'Leipziger Schule', 'city' => 'Leipzig']);
    Seminar::factory()->create(['title' => 'Tage Eins', 'partner_id' => $a->id, 'type' => 'sv_days', 'status' => SeminarStatus::Planning]);
    Seminar::factory()->create(['title' => 'Coaching Zwei', 'partner_id' => $b->id, 'type' => 'coaching', 'status' => SeminarStatus::Confirmed]);

    $this->actingAs($coordinator);
    $this->get(route('seminars.index'))->assertOk()->assertSee('Tage Eins')->assertSee('Coaching Zwei');
    $this->get(route('seminars.index', ['q' => 'Leipzig']))->assertSee('Coaching Zwei')->assertDontSee('Tage Eins');
    $this->get(route('seminars.index', ['status' => 'planning']))->assertSee('Tage Eins')->assertDontSee('Coaching Zwei');
    $this->get(route('seminars.index', ['type' => 'coaching']))->assertSee('Coaching Zwei')->assertDontSee('Tage Eins');
    $this->get(route('seminars.index'))->assertSee('<a class="vdbs-table__row-link" href="'.route('seminars.show', Seminar::query()->where('title', 'Tage Eins')->first()).'">', false);
});

// ---------- Termine ----------

it('adds and removes sessions with the history', function () {
    $coordinator = smUser(RoleKey::Coordination);
    $seminar = Seminar::factory()->create();
    $date = now()->addMonth()->toDateString();

    $this->actingAs($coordinator)->post(route('seminars.sessions.store', $seminar), ['date' => $date, 'start' => '09:00', 'end' => '15:30', 'location' => 'Aula'])->assertSessionHasNoErrors();

    $session = $seminar->sessions()->firstOrFail();
    expect($session->starts_at->format('H:i'))->toBe('09:00')->and($session->ends_at->format('H:i'))->toBe('15:30')->and($session->location)->toBe('Aula');

    $this->get(route('seminars.show', [$seminar, 'termine']))->assertSee('15:30')->assertSee('Aula');
    $this->get(route('seminars.show', [$seminar, 'verlauf']))->assertSee('Termin hinzugefügt');

    $this->delete(route('seminars.sessions.destroy', [$seminar, $session]))->assertRedirect(route('seminars.show', [$seminar, 'termine']));
    expect($seminar->sessions()->count())->toBe(0)
        ->and($seminar->events()->where('type', 'session_removed')->exists())->toBeTrue();
});

it('validates the session and keeps sessions of other seminars apart', function () {
    $this->actingAs(smUser(RoleKey::Coordination));
    $seminar = Seminar::factory()->create();
    $other = Seminar::factory()->create();
    $date = now()->addMonth()->toDateString();

    $this->post(route('seminars.sessions.store', $seminar), [])->assertSessionHasErrors(['date', 'start', 'end']);
    $this->post(route('seminars.sessions.store', $seminar), ['date' => $date, 'start' => '15:00', 'end' => '09:00'])->assertSessionHasErrors('end');
    $this->post(route('seminars.sessions.store', $seminar), ['date' => '2000-01-01', 'start' => '09:00', 'end' => '10:00'])->assertSessionHasErrors('date');

    smSession($other);
    $this->delete(route('seminars.sessions.destroy', [$seminar, $other->sessions()->first()]))->assertNotFound();
});

// ---------- Status ----------

it('walks through the status pipeline with history entries', function () {
    $coordinator = smUser(RoleKey::Coordination);
    $seminar = Seminar::factory()->create();

    $this->actingAs($coordinator);
    $this->post(route('seminars.status', $seminar), ['status' => 'planning', 'comment' => 'Schule hat zugesagt'])->assertSessionHasNoErrors();
    expect($seminar->fresh()->status)->toBe(SeminarStatus::Planning);

    smSession($seminar);
    $this->post(route('seminars.status', $seminar), ['status' => 'scheduled']);
    expect($seminar->fresh()->status)->toBe(SeminarStatus::Scheduled);

    $seminar->forceFill(['honorarium_cents' => 25000])->save();
    $this->post(route('seminars.status', $seminar), ['status' => 'confirmed']);
    $this->post(route('seminars.status', $seminar), ['status' => 'done']);
    $this->post(route('seminars.status', $seminar), ['status' => 'completed'])->assertRedirect(route('seminars.closure', $seminar));
    $this->post(route('seminars.closure.store', $seminar), ['skip_reason' => ['invoice' => 'Keine Rechnung nötig', 'team' => 'Team folgt nicht', 'evaluation' => 'Keine Auswertung', 'payments' => 'Entfällt']])->assertSessionHasNoErrors();

    expect($seminar->fresh()->status)->toBe(SeminarStatus::Completed)
        ->and($seminar->events()->where('type', 'status_changed')->count())->toBe(5);

    $entry = AuditEntry::query()->where('event', 'seminar.status_changed')->orderBy('id')->firstOrFail();
    expect($entry->context)->toEqual(['von' => 'Anfrage', 'nach' => 'In Planung']);

    $this->get(route('seminars.show', $seminar))->assertSee('Schule hat zugesagt')->assertSee('Abgeschlossen');
});

it('refuses jumps, missing sessions and a missing honorarium', function () {
    $this->actingAs(smUser(RoleKey::Coordination));
    $seminar = Seminar::factory()->create();

    $this->post(route('seminars.status', $seminar), ['status' => 'done'])->assertSessionHas('warning');
    expect($seminar->fresh()->status)->toBe(SeminarStatus::Request);

    $seminar->forceFill(['status' => SeminarStatus::Planning])->save();
    $this->post(route('seminars.status', $seminar), ['status' => 'scheduled'])->assertSessionHas('warning');
    expect($seminar->fresh()->status)->toBe(SeminarStatus::Planning);

    smSession($seminar);
    $seminar->forceFill(['status' => SeminarStatus::Scheduled])->save();
    $this->post(route('seminars.status', $seminar), ['status' => 'confirmed'])->assertSessionHas('warning');
    expect($seminar->fresh()->status)->toBe(SeminarStatus::Scheduled);

    $this->post(route('seminars.status', $seminar), ['status' => 'weg'])->assertSessionHasErrors('status');
});

it('cancels a seminar at any time and reopens it as a request', function () {
    $this->actingAs(smUser(RoleKey::Coordination));
    $seminar = Seminar::factory()->create(['status' => SeminarStatus::Confirmed]);

    $this->post(route('seminars.status', $seminar), ['status' => 'cancelled', 'comment' => 'Schule sagt ab']);
    expect($seminar->fresh()->status)->toBe(SeminarStatus::Cancelled);

    $this->post(route('seminars.status', $seminar), ['status' => 'request']);
    expect($seminar->fresh()->status)->toBe(SeminarStatus::Request);
});

it('adds notes to the history', function () {
    $this->actingAs(smUser(RoleKey::Coordination));
    $seminar = Seminar::factory()->create();

    $this->post(route('seminars.note', $seminar), ['note' => 'Rückruf am Montag'])->assertSessionHasNoErrors();
    $this->post(route('seminars.note', $seminar), ['note' => ''])->assertSessionHasErrors('note');

    $this->get(route('seminars.show', [$seminar, 'verlauf']))->assertSee('Rückruf am Montag');
});

it('saves the honorarium as an amount on the seminar and refuses unclear amounts', function () {
    $coordinator = smCoordinator();
    $this->actingAs($coordinator);
    $partner = smSchool($coordinator);
    $seminar = Seminar::factory()->create(['partner_id' => $partner->id]);

    $this->put(route('seminars.edit.step', [$seminar, 2]), smForm($partner, ['honorarium' => '150,00', 'leader_rate' => '25']))->assertSessionHasNoErrors();
    expect($seminar->fresh()->honorarium_cents)->toBe(15000)->and($seminar->fresh()->leader_rate_cents)->toBe(2500);

    $this->put(route('seminars.edit.step', [$seminar, 2]), smForm($partner, ['honorarium' => 'viel']))->assertSessionHasErrors('honorarium');
    expect($seminar->fresh()->honorarium_cents)->toBe(15000);

    $this->put(route('seminars.edit.step', [$seminar, 2]), smForm($partner, ['honorarium' => '']))->assertSessionHasNoErrors();
    expect($seminar->fresh()->honorarium_cents)->toBeNull();
});

it('edits a seminar on three subpages and keeps the other pages values', function () {
    $coordinator = smCoordinator();
    $partner = smSchool($coordinator);
    $seminar = Seminar::factory()->create(['partner_id' => $partner->id, 'title' => 'Bleibt', 'type' => 'sv_days', 'honorarium_cents' => 15000]);

    foreach ([1, 2, 3] as $step) {
        $this->actingAs($coordinator)->get(route('seminars.edit', [$seminar, $step]))->assertOk()
            ->assertSee('Schule und Leistung')->assertSee('Details und Honorar');
    }

    $this->actingAs($coordinator)->put(route('seminars.edit.step', [$seminar, 3]), ['notes' => 'Nur die Notiz'])->assertSessionHasNoErrors();

    $fresh = $seminar->fresh();
    expect($fresh->notes)->toBe('Nur die Notiz')
        ->and($fresh->title)->toBe('Bleibt')
        ->and($fresh->honorarium_cents)->toBe(15000);

    $this->actingAs($coordinator)->put(route('seminars.edit.step', [$seminar, 1]), ['title' => '', 'type' => 'coaching'])->assertSessionHasErrors('title');
    expect($seminar->fresh()->title)->toBe('Bleibt');
});
