<?php

use App\Modules\Access\Models\User;
use App\Modules\AccessGovernance\Enums\RoleAssignmentSource;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Models\Role;
use App\Modules\AccessGovernance\Models\RoleAssignment;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Enums\PartnerType;
use App\Modules\Partners\Models\Coordination;
use App\Modules\Partners\Models\Partner;
use App\Modules\People\Models\Person;
use App\Modules\Seminars\Enums\SeminarStatus;
use App\Modules\Seminars\Services\SeminarAdministration;
use App\Modules\Seminars\Models\Seminar;
use App\Modules\Seminars\Models\SeminarRoom;
use App\Modules\Seminars\Models\SeminarSession;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);
});

function splUser(RoleKey ...$roles): User
{
    $person = Person::factory()->create();
    $user = User::factory()->create(['person_id' => $person->id, 'email' => $person->email]);

    foreach ($roles as $role) {
        RoleAssignment::query()->create(['user_id' => $user->id, 'role_id' => Role::query()->where('key', $role->value)->value('id'), 'source' => RoleAssignmentSource::Manual, 'starts_at' => now()->subMinute()]);
    }

    return $user;
}

function splSchool(string $name, ?Coordination $coordination, PartnerStatus $status = PartnerStatus::Active): Partner
{
    return Partner::factory()->create(['name' => $name, 'type' => PartnerType::School->value, 'status' => $status, 'coordination_id' => $coordination?->id]);
}

it('offers only partner schools in the seminar form, and only the own coordination for coordination users', function () {
    $own = Coordination::factory()->create();
    $other = Coordination::factory()->create();
    $coordinator = splUser(RoleKey::Coordination);
    $own->members()->attach($coordinator);

    splSchool('Eigene Partnerschule', $own);
    splSchool('Fremde Partnerschule', $other);
    splSchool('Nur Anfrage', $own, PartnerStatus::InList);

    $this->actingAs($coordinator)->get(route('seminars.create', 1))
        ->assertSee('Eigene Partnerschule')
        ->assertDontSee('Fremde Partnerschule')
        ->assertDontSee('Nur Anfrage');

    $staff = splUser(RoleKey::AdministrationStaff);
    $this->actingAs($staff)->get(route('seminars.create', 1))
        ->assertSee('Eigene Partnerschule')
        ->assertSee('Fremde Partnerschule')
        ->assertDontSee('Nur Anfrage');
});

it('refuses a school outside the own coordination when a coordination user stores a seminar', function () {
    $own = Coordination::factory()->create();
    $other = Coordination::factory()->create();
    $coordinator = splUser(RoleKey::Coordination);
    $own->members()->attach($coordinator);
    $foreign = splSchool('Fremde Schule', $other);

    $this->actingAs($coordinator)->post(route('seminars.create.step', 1), ['title' => 'SV-Tage', 'type' => 'sv_days', 'partner_id' => $foreign->id])
        ->assertSessionHasErrors('partner_id');
});

it('creates a seminar through the three steps and keeps the entries of earlier steps', function () {
    $coordination = Coordination::factory()->create();
    $coordinator = splUser(RoleKey::Coordination);
    $coordination->members()->attach($coordinator);
    $school = splSchool('Musterschule', $coordination);

    $this->actingAs($coordinator)->post(route('seminars.create.step', 1), ['title' => 'SV-Tage Herbst', 'type' => 'sv_days', 'partner_id' => $school->id])
        ->assertRedirect(route('seminars.create', 2));

    $this->post(route('seminars.create.step', 2), ['grade_level' => 'Klasse 9', 'expected_participants' => '24', 'honorarium' => '150,00'])
        ->assertRedirect(route('seminars.create', 3));

    $this->get(route('seminars.create', 1))->assertSee('SV-Tage Herbst');

    $this->post(route('seminars.store'), ['notes' => '<p>Bitte früh anreisen</p>'])->assertSessionHasNoErrors();

    $seminar = Seminar::query()->where('title', 'SV-Tage Herbst')->firstOrFail();
    expect($seminar->partner_id)->toBe($school->id)
        ->and($seminar->coordination_id)->toBe($coordination->id)
        ->and($seminar->grade_level)->toBe('Klasse 9')
        ->and($seminar->honorarium_cents)->toBe(15000)
        ->and($seminar->notes)->toContain('früh anreisen');
});

it('sends the user back to the step with the missing entry instead of creating a seminar', function () {
    $this->actingAs(splUser(RoleKey::AdministrationStaff))->post(route('seminars.store'))
        ->assertRedirect(route('seminars.create', 1))
        ->assertSessionHasErrors('title');

    expect(Seminar::query()->count())->toBe(0);
});

it('connects a room to a session by search and shows it on the seminar', function () {
    $user = splUser(RoleKey::AdministrationStaff);
    $seminar = Seminar::factory()->create();
    $room = SeminarRoom::query()->create(['name' => 'Aula Süd', 'city' => 'Berlin', 'active' => true]);

    $this->actingAs($user)->getJson(route('seminar-rooms.search', ['q' => 'Aula']))
        ->assertOk()
        ->assertJsonFragment(['id' => $room->id, 'label' => 'Aula Süd · Berlin']);

    $this->post(route('seminars.sessions.store', $seminar), ['date' => now()->addMonth()->toDateString(), 'start' => '09:00', 'end' => '15:00', 'room_id' => $room->id])
        ->assertSessionHasNoErrors();

    $session = SeminarSession::query()->where('seminar_id', $seminar->id)->firstOrFail();
    expect($session->room_id)->toBe($room->id)->and($session->placeName())->toBe('Aula Süd · Berlin');

    $this->actingAs($user)->get(route('seminars.show', [$seminar, 'termine']))->assertSee('Aula Süd · Berlin')->assertSee('Termin hinzufügen');
});

it('refuses an inactive room for a session and hides it from the search', function () {
    $user = splUser(RoleKey::AdministrationStaff);
    $seminar = Seminar::factory()->create();
    $room = SeminarRoom::query()->create(['name' => 'Alter Raum', 'active' => false]);

    $this->actingAs($user)->getJson(route('seminar-rooms.search', ['q' => 'Alter']))->assertOk()->assertJsonCount(0);

    $this->actingAs($user)->post(route('seminars.sessions.store', $seminar), ['date' => now()->addMonth()->toDateString(), 'start' => '09:00', 'end' => '15:00', 'room_id' => $room->id])
        ->assertSessionHasErrors('room_id');
});

it('deactivates a room that has sessions instead of deleting it', function () {
    $user = splUser(RoleKey::AdministrationStaff);
    $room = SeminarRoom::query()->create(['name' => 'Mensa', 'active' => true]);
    $seminar = Seminar::factory()->create();
    SeminarSession::query()->create(['seminar_id' => $seminar->id, 'starts_at' => now()->addWeek(), 'ends_at' => now()->addWeek()->addHours(2), 'room_id' => $room->id]);

    $this->actingAs($user)->delete(route('seminar-rooms.destroy', $room))->assertSessionHas('warning');

    expect($room->fresh()->active)->toBeFalse();
});

it('lists the upcoming sessions of all seminars, past ones only on request', function () {
    $user = splUser(RoleKey::AdministrationStaff);
    $seminar = Seminar::factory()->create(['title' => 'Listenseminar']);
    SeminarSession::query()->create(['seminar_id' => $seminar->id, 'starts_at' => now()->addWeek(), 'ends_at' => now()->addWeek()->addHours(2), 'location' => 'Freie Ortsangabe']);
    SeminarSession::query()->create(['seminar_id' => $seminar->id, 'starts_at' => now()->subMonth(), 'ends_at' => now()->subMonth()->addHours(2)]);

    $this->actingAs($user)->get(route('seminars.sessions.index'))
        ->assertOk()->assertSee('Listenseminar')->assertSee('Freie Ortsangabe');

    $this->actingAs($user)->get(route('seminars.sessions.index', ['zeitraum' => 'alle']))->assertOk()->assertSee('Listenseminar');
});

it('shows the seminar overview and the rooms as their own pages', function () {
    $user = splUser(RoleKey::AdministrationStaff);

    $this->actingAs($user)->get(route('seminars.overview'))->assertOk()->assertSee('Neue Anfragen');
    $this->actingAs($user)->get(route('seminar-rooms.index'))->assertOk()->assertSee('Räume');
});

it('stores a room as an external place with contact data, without a school', function () {
    $user = splUser(RoleKey::AdministrationStaff);

    $this->actingAs($user)->get(route('seminar-rooms.create'))->assertOk()->assertDontSee('name="partner_id"');

    $this->actingAs($user)->post(route('seminar-rooms.store'), [
        'name' => 'Aula Süd',
        'street' => 'Musterweg 4',
        'postal_code' => '12345',
        'city' => 'Berlin',
        'contact_name' => 'Frau Beispiel',
        'contact_email' => 'kontakt@example.org',
        'contact_phone' => '030 1234567',
        'website' => 'aula-sued.example.org',
        'description' => 'Helle Aula mit Bühne.',
        'features' => "barrierefrei\nTageslicht",
        'equipment' => 'Beamer, Flipchart',
        'capacity' => '40',
    ])->assertSessionHasNoErrors();

    $room = SeminarRoom::query()->where('name', 'Aula Süd')->firstOrFail();

    expect($room->website)->toBe('https://aula-sued.example.org')
        ->and($room->contact_email)->toBe('kontakt@example.org')
        ->and($room->features)->toBe("barrierefrei\nTageslicht")
        ->and($room->equipment)->toBe('Beamer, Flipchart')
        ->and($room->label())->toBe('Aula Süd · Berlin')
        ->and($room->active)->toBeTrue();
});

it('refuses an invalid contact e-mail or website for a room', function () {
    $user = splUser(RoleKey::AdministrationStaff);

    $this->actingAs($user)->post(route('seminar-rooms.store'), ['name' => 'Mensa', 'contact_email' => 'kein-mail', 'website' => 'http://'])
        ->assertSessionHasErrors(['contact_email', 'website']);

    expect(SeminarRoom::query()->count())->toBe(0);
});

it('shows the stored room values when editing', function () {
    $user = splUser(RoleKey::AdministrationStaff);
    $room = SeminarRoom::query()->create(['name' => 'Haus der Jugend', 'city' => 'Potsdam', 'equipment' => 'WLAN', 'active' => true]);

    $this->actingAs($user)->get(route('seminar-rooms.edit', $room))
        ->assertOk()->assertSee('Haus der Jugend')->assertSee('WLAN')->assertDontSee('name="partner_id"');
});

it('no longer offers the removed fields for seminars', function () {
    $user = splUser(RoleKey::AdministrationStaff);
    $seminar = Seminar::factory()->create();

    $this->actingAs($user)->get(route('seminars.edit', $seminar))
        ->assertOk()
        ->assertDontSee('Kostenstelle')
        ->assertDontSee('Anzahl Klassen');
});

it('explains that only a scheduled seminar can be published to the team', function () {
    $user = splUser(RoleKey::AdministrationStaff);
    $seminar = Seminar::factory()->create(['status' => SeminarStatus::Planning, 'team_needed' => 2, 'application_deadline' => now()->addWeek()->toDateString()]);
    app(SeminarAdministration::class)->addSession($seminar, ['date' => now()->addMonth()->toDateString(), 'start' => '09:00', 'end' => '15:00', 'location' => 'Aula'], $user);

    $this->actingAs($user)->get(route('seminars.show', [$seminar, 'team']))
        ->assertOk()->assertSee('Status ist „Terminiert“ (jetzt: In Planung)')->assertSee('Zum Ausschreiben setzen Sie das Seminar');

    $this->actingAs($user)->post(route('seminars.team.publish', $seminar))->assertRedirect(route('seminars.show', [$seminar, 'team']))->assertSessionHas('error');
});

it('sends the team announcement to active team members when a seminar is published', function () {
    Mail::fake();
    $coordinator = splUser(RoleKey::Coordination);
    $team = splUser(RoleKey::Team);
    $optedOut = splUser(RoleKey::Team);
    $optedOut->update(['email' => 'abgemeldet@example.org']);
    DB::table('notification_preferences')->insert(['user_id' => $optedOut->id, 'key' => 'team_mailings', 'enabled' => false]);

    $seminar = Seminar::factory()->create([
        'status' => SeminarStatus::Scheduled, 'team_needed' => 2, 'application_deadline' => now()->addWeek()->toDateString(),
        'contract_confirmed_at' => now(), 'expected_participants' => 20, 'grade_level' => 'Klasse 7', 'honorarium_cents' => 15000,
    ]);
    app(SeminarAdministration::class)->addSession($seminar, ['date' => now()->addMonth()->toDateString(), 'start' => '09:00', 'end' => '15:00', 'location' => 'Aula'], $coordinator);

    $this->actingAs($coordinator)->post(route('seminars.team.publish', $seminar))->assertSessionHas('success');

    Mail::assertSent(\App\Modules\Seminars\Mail\SeminarPublishedMail::class, fn ($mail) => $mail->hasTo($team->email));
    Mail::assertNotSent(\App\Modules\Seminars\Mail\SeminarPublishedMail::class, fn ($mail) => $mail->hasTo('abgemeldet@example.org'));
});
