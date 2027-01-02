<?php

use App\Modules\Access\Models\User;
use App\Modules\AccessGovernance\Enums\RoleAssignmentSource;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Models\Role;
use App\Modules\AccessGovernance\Models\RoleAssignment;
use App\Modules\Audit\Models\AuditEntry;
use App\Modules\Membership\Enums\MembershipEventType;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\People\Models\Person;
use Database\Seeders\RoleSeeder;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);
});

function mtBoard(): User
{
    $person = Person::factory()->create();
    $user = User::factory()->create(['person_id' => $person->id, 'email' => $person->email]);

    RoleAssignment::query()->create([
        'user_id' => $user->id,
        'role_id' => Role::query()->where('key', RoleKey::BoardMember->value)->value('id'),
        'source' => RoleAssignmentSource::Manual,
        'starts_at' => now()->subMinute(),
    ]);

    return $user;
}

/** @param  list<string>  $lines */
function mtCsv(array $lines): string
{
    return implode("\n", $lines)."\n";
}

function mtImport(array $lines): TestResponse
{
    return test()->actingAs(mtBoard())->post(route('membership.import.store'), ['list' => mtCsv($lines)]);
}

const MT_HEADER = 'Vorname;Nachname;Geburtsdatum;E-Mail;Beitritt;Austritt;Notiz';

it('downloads the import template with the expected columns', function () {
    $response = $this->actingAs(mtBoard())->get(route('membership.import.template'))->assertOk();

    expect($response->streamedContent())->toContain('Vorname;Nachname;Geburtsdatum;E-Mail;Beitritt;Austritt;Notiz');
});

it('shows a preview and saves nothing until the import is confirmed', function () {
    $list = mtCsv([MT_HEADER, 'Anna;Aktiv;01.02.1980;anna@example.org;01.01.2020;;Altbestand', 'Bernd;Antrag;;;;;']);

    $this->actingAs(mtBoard())->post(route('membership.import.preview'), ['list' => $list])
        ->assertOk()
        ->assertSee('Anna')
        ->assertSee('Bernd');

    expect(Membership::query()->count())->toBe(0);
});

it('imports admitted, requested and ended memberships with their history', function () {
    mtImport([MT_HEADER, 'Anna;Aktiv;01.02.1980;anna@example.org;01.01.2020;;Altbestand', 'Bernd;Antrag;;;;;', 'Carla;Ende;;;01.01.2018;31.12.2019;']);

    $anna = Membership::query()->where('first_name', 'Anna')->firstOrFail();
    $bernd = Membership::query()->where('first_name', 'Bernd')->firstOrFail();
    $carla = Membership::query()->where('first_name', 'Carla')->firstOrFail();

    expect($anna->status)->toBe(MembershipStatus::Active)
        ->and($anna->birth_date->toDateString())->toBe('1980-02-01')
        ->and($anna->email)->toBe('anna@example.org')
        ->and($anna->starts_on->toDateString())->toBe('2020-01-01')
        ->and($anna->person_id)->toBeNull()
        ->and($anna->events()->where('type', MembershipEventType::AdmittedDirectly->value)->exists())->toBeTrue()
        ->and($bernd->status)->toBe(MembershipStatus::Requested)
        ->and($carla->status)->toBe(MembershipStatus::Ended)
        ->and($carla->ends_on->toDateString())->toBe('2019-12-31')
        ->and($carla->events()->where('type', MembershipEventType::TerminationSet->value)->exists())->toBeTrue()
        ->and($carla->events()->where('type', MembershipEventType::Ended->value)->exists())->toBeTrue();

    $entry = AuditEntry::query()->where('event', 'memberships.imported')->firstOrFail();
    expect($entry->context)->toEqual(['anzahl' => 3]);
});

it('imports nothing and names the line when a date is invalid', function () {
    $this->actingAs(mtBoard())->post(route('membership.import.store'), ['list' => mtCsv([MT_HEADER, 'Anna;Aktiv;;;01.01.2020;;', 'Bernd;Falsch;;;31.02.2020;;'])])
        ->assertRedirect(route('membership.import'))
        ->assertSessionHas('import_error_count', 1);

    expect(Membership::query()->count())->toBe(0);
});

it('refuses a duplicate within the list and an open membership that already exists', function () {
    $this->actingAs(mtBoard())->post(route('membership.import.preview'), ['list' => mtCsv([MT_HEADER, 'Anna;Aktiv;01.02.1980;;;;', 'Anna;Aktiv;01.02.1980;;;;'])])
        ->assertSee('Kommt schon in Zeile 2 vor');

    Membership::query()->create(['first_name' => 'Clara', 'last_name' => 'Bestand', 'birth_date' => '1970-05-05', 'source' => 'manual', 'status' => MembershipStatus::Requested, 'requested_on' => now()->toDateString()]);

    $this->actingAs(mtBoard())->post(route('membership.import.preview'), ['list' => mtCsv([MT_HEADER, 'Clara;Bestand;05.05.1970;;;;'])])
        ->assertSee('schon eine beantragte oder laufende Mitgliedschaft');

    expect(Membership::query()->count())->toBe(1);
});

it('refuses an exit before the joining date and an exit without a joining date', function () {
    $this->actingAs(mtBoard())->post(route('membership.import.preview'), ['list' => mtCsv([MT_HEADER, 'Anna;Vor;;;01.01.2020;01.01.2019;', 'Bernd;Ohne;;;;01.01.2019;'])])
        ->assertSee('Das Austrittsdatum liegt vor dem Beitritt')
        ->assertSee('Ein Austritt braucht ein Beitrittsdatum');
});

it('refuses a list without first and last name columns or with unknown columns', function () {
    $this->actingAs(mtBoard())->post(route('membership.import.preview'), ['list' => mtCsv(['Vorname;Geburtsdatum', 'Anna;01.01.1980'])])
        ->assertSee('Die Spalten Vorname und Nachname fehlen');

    $this->actingAs(mtBoard())->post(route('membership.import.preview'), ['list' => mtCsv(['Vorname;Nachname;Telefon', 'Anna;Beispiel;0123'])])
        ->assertSee('Unbekannte Spalte');
});

it('keeps the import to the board: other members get no access', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('membership.import'))->assertForbidden();
    $this->actingAs($member)->get(route('membership.export'))->assertForbidden();
});

it('exports the list with the chosen filter and protects spreadsheet formulas', function () {
    Membership::query()->create(['first_name' => '=HYPERLINK', 'last_name' => 'Formel', 'source' => 'manual', 'status' => MembershipStatus::Active, 'requested_on' => now()->toDateString(), 'starts_on' => '2020-01-01']);
    Membership::query()->create(['first_name' => 'Dora', 'last_name' => 'Antrag', 'email' => 'dora@example.org', 'source' => 'online', 'status' => MembershipStatus::Requested, 'requested_on' => now()->toDateString()]);

    $response = $this->actingAs(mtBoard())->get(route('membership.export', ['status' => 'requested']))->assertOk();
    $content = $response->streamedContent();

    expect($response->headers->get('Content-Type'))->toContain('text/csv')
        ->and($content)->toContain('Vorname;Nachname;Geburtsdatum;E-Mail;Status')
        ->and($content)->toContain('Dora;Antrag;;dora@example.org;Beantragt;')
        ->and($content)->toContain('Online-Antrag')
        ->and($content)->not->toContain('Formel');

    $all = $this->actingAs(mtBoard())->get(route('membership.export'))->streamedContent();
    expect($all)->toContain("'=HYPERLINK");

    expect(AuditEntry::query()->where('event', 'memberships.exported')->exists())->toBeTrue();
});
