<?php

use App\Modules\Access\Models\User;
use App\Modules\AccessGovernance\Enums\RoleAssignmentSource;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Models\Role;
use App\Modules\AccessGovernance\Models\RoleAssignment;
use App\Modules\People\Models\Person;
use App\Modules\Seminars\Enums\ApplicationStatus;
use App\Modules\Seminars\Enums\SeminarStatus;
use App\Modules\Seminars\Models\Seminar;
use App\Modules\Seminars\Models\SeminarApplication;
use App\Modules\Seminars\Models\SeminarDocument;
use App\Modules\Seminars\Models\SeminarReport;
use App\Modules\Seminars\Services\SeminarAdministration;
use App\Modules\Seminars\Services\SeminarReadiness;
use App\Modules\Seminars\Services\TeamApplications;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);
    Mail::fake();
});

function spUser(?RoleKey $role = null): User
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

function spSeminar(array $attributes = []): Seminar
{
    $seminar = Seminar::factory()->create($attributes + ['status' => SeminarStatus::Scheduled, 'team_needed' => 2, 'application_deadline' => now()->addWeek()->toDateString()]);
    $coordinator = spUser(RoleKey::Coordination);
    app(SeminarAdministration::class)->addSession($seminar, ['date' => now()->addMonth()->toDateString(), 'start' => '09:00', 'end' => '15:00'], $coordinator);
    app(SeminarAdministration::class)->addSession($seminar, ['date' => now()->addMonths(2)->toDateString(), 'start' => '09:00', 'end' => '15:00'], $coordinator);

    return $seminar->fresh();
}

it('blocks publishing until the school contract for this seminar is confirmed', function () {
    $seminar = spSeminar(['published_at' => null]);
    $checks = app(SeminarReadiness::class)->checks($seminar);

    expect(collect($checks)->firstWhere('label', 'Schulvertrag für dieses Seminar bestätigt')['ok'])->toBeFalse();

    $this->actingAs(spUser(RoleKey::Coordination))->post(route('seminars.team.publish', $seminar))->assertRedirect();
    expect($seminar->fresh()->published_at)->toBeNull();
});

it('lets applicants choose the days they can attend and requires at least one day', function () {
    $seminar = spSeminar();
    $user = spUser(RoleKey::Team);
    $first = $seminar->sessions->first();

    $application = app(TeamApplications::class)->apply($seminar, $user, null, false, [$first->id]);

    expect($application->days()->count())->toBe(2)
        ->and($application->days()->where('available', true)->count())->toBe(1);

    $other = spUser(RoleKey::Team);
    expect(fn () => app(TeamApplications::class)->apply($seminar, $other, null, false, []))->toThrow(DomainException::class);
});

it('shows the team seminar page only to confirmed members', function () {
    $seminar = spSeminar();
    $member = spUser(RoleKey::Team);
    SeminarApplication::query()->create(['seminar_id' => $seminar->id, 'user_id' => $member->id, 'status' => ApplicationStatus::Confirmed]);

    $this->actingAs(spUser(RoleKey::Team))->get(route('seminar-applications.show', $seminar))->assertNotFound();
    $this->actingAs($member)->get(route('seminar-applications.show', $seminar))->assertOk();
});

it('lets only the lead and the coordination write the seminar report', function () {
    $seminar = spSeminar(['status' => SeminarStatus::Done]);
    $lead = spUser(RoleKey::Team);
    $member = spUser(RoleKey::Team);
    SeminarApplication::query()->create(['seminar_id' => $seminar->id, 'user_id' => $lead->id, 'status' => ApplicationStatus::Confirmed, 'is_lead' => true]);
    SeminarApplication::query()->create(['seminar_id' => $seminar->id, 'user_id' => $member->id, 'status' => ApplicationStatus::Confirmed]);

    $this->actingAs($member)->put(route('seminar-applications.report.save', $seminar), ['course' => 'x'])->assertForbidden();
    $this->actingAs($lead)->put(route('seminar-applications.report.save', $seminar), ['course' => 'Gut verlaufen', 'submit' => '1'])->assertRedirect();

    expect(SeminarReport::query()->where('seminar_id', $seminar->id)->value('submitted_at'))->not->toBeNull();
});

it('does not release protected documents to the team', function () {
    $seminar = spSeminar();
    $document = SeminarDocument::query()->create([
        'seminar_id' => $seminar->id, 'kind' => 'contract', 'title' => 'Vertrag', 'original_name' => 'v.pdf', 'path' => 'x/v.pdf', 'mime' => 'application/pdf', 'size' => 10, 'is_snapshot' => false,
    ]);

    $this->actingAs(spUser(RoleKey::Coordination))->post(route('seminars.documents.share', [$seminar, $document]), ['visible' => 1])->assertRedirect();
    expect($document->fresh()->visible_to_team)->toBeFalse();
});
