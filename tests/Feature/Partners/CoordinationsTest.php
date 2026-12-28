<?php

use App\Modules\Access\Models\User;
use App\Modules\AccessGovernance\Enums\RoleAssignmentSource;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Models\Role;
use App\Modules\AccessGovernance\Models\RoleAssignment;
use App\Modules\People\Models\Person;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Mail\CoordinationMessageMail;
use App\Modules\Partners\Models\Coordination;
use App\Modules\Partners\Models\Partner;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);
});

function coUser(?RoleKey $role = null): User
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

function ptCsvFile(string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent('schulen.csv', $content);
}

it('lets the Geschäftsstelle create and maintain coordinations with an email address', function () {
    $this->actingAs(coUser(RoleKey::AdministrationStaff));
    $member = coUser(RoleKey::Coordination);

    $this->get(route('coordinations.create'))->assertOk();
    $this->post(route('coordinations.store'), ['name' => 'Koordination Nord', 'members' => [$member->id]])->assertSessionHasErrors('email');
    $this->post(route('coordinations.store'), ['name' => 'Koordination Nord', 'email' => 'kein-mail', 'members' => [$member->id]])->assertSessionHasErrors('email');

    $this->post(route('coordinations.store'), ['name' => 'Koordination Nord', 'email' => 'Nord@VDB.schule', 'members' => [$member->id]])->assertSessionHasNoErrors();
    $coordination = Coordination::query()->where('name', 'Koordination Nord')->firstOrFail();
    expect($coordination->email)->toBe('nord@vdb.schule')->and($coordination->members->pluck('id')->all())->toBe([$member->id]);

    $this->put(route('coordinations.update', $coordination), ['name' => 'Koordination Nord', 'email' => 'nord-neu@vdb.schule'])->assertSessionHasNoErrors();
    expect($coordination->fresh()->email)->toBe('nord-neu@vdb.schule')->and($coordination->fresh()->members)->toHaveCount(0);
});

it('keeps the coordination itself out of managing its own team', function () {
    $coordination = Coordination::factory()->create();

    $this->actingAs(coUser(RoleKey::Coordination))->get(route('coordinations.edit', $coordination))->assertForbidden();
    $this->put(route('coordinations.update', $coordination), ['name' => 'Anders', 'email' => 'anders@vdb.schule'])->assertForbidden();
    expect($coordination->fresh()->name)->not->toBe('Anders');
});

it('shows the coordination only for active schools and sends a message with the school in the subject', function () {
    Mail::fake();
    $staff = coUser(RoleKey::AdministrationStaff);
    $this->actingAs($staff);

    $coordination = Coordination::factory()->create(['email' => 'nord@vdb.schule']);
    $active = Partner::factory()->create(['name' => 'Gesamtschule Nord', 'status' => PartnerStatus::Active, 'coordination_id' => $coordination->id]);
    $paused = Partner::factory()->create(['name' => 'Pausierte Schule', 'status' => PartnerStatus::Paused, 'coordination_id' => $coordination->id]);

    $this->get(route('partners.index'))->assertOk()->assertSee('data-vdbs-dialog-open="coord-mail-'.$active->id.'"', false)->assertDontSee('coord-mail-'.$paused->id);

    $this->post(route('partners.coordination.message', $active), ['topic' => 'Terminwunsch', 'body' => 'Können wir im Herbst tagen?'])->assertSessionHasNoErrors();
    Mail::assertSent(CoordinationMessageMail::class, fn (CoordinationMessageMail $mail): bool => $mail->hasTo('nord@vdb.schule')
        && $mail->envelope()->subject === 'Schule Gesamtschule Nord · Terminwunsch'
        && $mail->hasReplyTo($staff->email));

    $this->post(route('partners.coordination.message', $paused), ['topic' => 'Hallo', 'body' => 'Text'])->assertSessionHasErrors('coordination');
    Mail::assertSentCount(1);
});

it('imports the coordination by name, refuses unknown names and exports the coordination of every school', function () {
    $staff = coUser(RoleKey::AdministrationStaff);
    $this->actingAs($staff);
    $nord = Coordination::factory()->create(['name' => 'Koordination Nord']);

    $csv = "\xEF\xBB\xBF"."Name;Koordination;Status;Ort\n"
        ."Schule Eins;koordination nord;aktiv;Leipzig\n"
        ."Schule Zwei;;vergangen;Bonn\n";
    $this->post(route('partners.import.store'), ['file' => ptCsvFile($csv)])->assertSessionHas('success', '2 Schulen importiert.');

    expect(Partner::query()->where('name', 'Schule Eins')->value('coordination_id'))->toBe($nord->id)
        ->and(Partner::query()->where('name', 'Schule Zwei')->value('coordination_id'))->toBeNull();

    $this->post(route('partners.import.store'), ['file' => ptCsvFile("Name;Koordination\nSchule Drei;Unbekannt\n")])
        ->assertSessionHas('import_error_count', 1);
    expect(session('import_errors')[0] ?? '')->toContain('Koordination „Unbekannt“ gibt es nicht');

    $export = $this->get(route('partners.export'))->streamedContent();
    expect($export)->toContain('Koordination')->toContain('Koordination Nord');
});
