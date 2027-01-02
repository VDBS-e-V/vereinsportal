<?php

use App\Modules\Access\Models\User;
use App\Modules\AccessGovernance\Enums\RoleAssignmentSource;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Models\Role;
use App\Modules\AccessGovernance\Models\RoleAssignment;
use App\Modules\Audit\Enums\AuditEvent;
use App\Modules\Audit\Models\AuditEntry;
use App\Modules\WebControl\Models\HeaderLink;
use App\Modules\WebControl\Models\MenuItem;
use App\Modules\WebControl\Models\WebLock;
use App\Modules\WebControl\Services\WebSettings;
use App\Support\PortalAreas;
use App\Support\PortalNavigation;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->withoutVite();
});

function wcUser(?RoleKey ...$roles): User
{
    test()->seed(RoleSeeder::class);
    $user = User::factory()->create();

    foreach (array_filter($roles) as $role) {
        RoleAssignment::query()->create(['user_id' => $user->id, 'role_id' => Role::query()->where('key', $role->value)->value('id'), 'source' => RoleAssignmentSource::Manual, 'starts_at' => now()->subDay()]);
    }

    return $user;
}

it('keeps Web Controll for the administration only', function () {
    $routes = ['web-control.headers.index', 'web-control.footer.edit', 'web-control.areas.index', 'web-control.settings'];

    foreach ([RoleKey::BoardMember, RoleKey::AdministrationStaff, RoleKey::Member] as $role) {
        $this->actingAs(wcUser($role));

        foreach ($routes as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    $this->actingAs(wcUser(RoleKey::Administration));

    foreach ($routes as $route) {
        $this->get(route($route))->assertOk();
    }
});

it('lists Web Controll with its four pages in the Admins area', function () {
    $this->actingAs(wcUser(RoleKey::Administration))->get(route('admins.home'))
        ->assertOk()
        ->assertSee('Web Controll')
        ->assertSee('Headers')
        ->assertSee('Footer')
        ->assertSee('Bereiche')
        ->assertSee('Einstellungen');
});

it('moves the system settings to Web Controll', function () {
    expect(Route::has('system.settings'))->toBeFalse()
        ->and(Route::has('web-control.settings'))->toBeTrue();
});

it('adds a header link and shows it to everyone, and records the change', function () {
    $admin = wcUser(RoleKey::Administration);

    $this->actingAs($admin)->post(route('web-control.areas.connections.store'), [
        'label' => 'Moodle',
        'url' => 'https://moodle.example.org',
        'position' => 2,
        'active' => '1',
    ])->assertRedirect(route('web-control.areas.index'));

    expect(HeaderLink::query()->where('label', 'Moodle')->value('active'))->toBeTrue();
    expect(AuditEntry::query()->where('event', AuditEvent::WebContentChanged->value)->exists())->toBeTrue();

    auth()->logout();

    $this->get('/')->assertOk()->assertSee('https://moodle.example.org', false);
});

it('lists every menu area under Headers, without areas or external links', function () {
    $html = $this->actingAs(wcUser(RoleKey::Administration))->get(route('web-control.headers.index'))
        ->assertOk()
        ->assertSee('Menübereiche')
        ->assertSee('Vorstand')
        ->assertSee('Schulen')
        ->assertDontSee('Externe Anbindungen')
        ->getContent();

    expect($html)->not->toContain('Bereiche des Portals');
});

it('opens the editor of a menu area with its entries in order', function () {
    $this->actingAs(wcUser(RoleKey::Administration))->get(route('web-control.headers.edit', 'vorstand'))
        ->assertOk()
        ->assertSee('Menü „Vorstand“')
        ->assertSee('Mitgliedschaften')
        ->assertSee('Eintrag hinzufügen');

    $this->actingAs(wcUser(RoleKey::Administration))->get('/admins/web-control/headers/unbekannt')->assertNotFound();
});

/** @return array<int, array<string, mixed>> */
function menuRow(array $overrides = []): array
{
    return array_merge(['id' => null, 'depth' => 0, 'label' => 'Eintrag', 'target' => 'group', 'url' => '', 'active' => true], $overrides);
}

it('saves a menu tree with a group, a page and an external link, and shows it to its members', function () {
    $member = wcUser(RoleKey::Member);

    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.headers.update', 'mitglieder'), [
        'items' => json_encode([
            menuRow(['label' => 'Startseite', 'target' => 'route:member.home']),
            menuRow(['label' => 'Hilfe']),
            menuRow(['depth' => 1, 'label' => 'Mein Anliegen', 'target' => 'external', 'url' => 'https://hilfe.example.org']),
        ]),
    ])->assertRedirect(route('web-control.headers.edit', 'mitglieder'));

    $rows = app(\App\Modules\WebControl\Services\WebMenu::class)->editorRows('mitglieder');
    expect(array_column($rows, 'label'))->toBe(['Startseite', 'Hilfe', 'Mein Anliegen'])
        ->and(array_column($rows, 'depth'))->toBe([0, 0, 1]);

    $this->actingAs($member)->get(route('member.home'))
        ->assertOk()
        ->assertSee('Mein Anliegen')
        ->assertSee('https://hilfe.example.org', false);
});

it('gives a menu entry the permission of its page, so a member does not see an entry to a board page', function () {
    $member = wcUser(RoleKey::Member);

    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.headers.update', 'mitglieder'), [
        'items' => json_encode([menuRow(['label' => 'Geheimer Link', 'target' => 'route:board.overview'])]),
    ])->assertRedirect();

    $this->actingAs($member)->get(route('member.home'))->assertOk()->assertDontSee('Geheimer Link');
});

it('refuses targets that are not in the catalog', function () {
    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.headers.update', 'mitglieder'), [
        'items' => json_encode([menuRow(['label' => 'Frei', 'target' => 'route:web-control.settings'])]),
    ])->assertSessionHasErrors('items.0.target');

    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.headers.update', 'mitglieder'), [
        'items' => json_encode([menuRow(['label' => 'Frei', 'target' => 'route:gibt.es.nicht'])]),
    ])->assertSessionHasErrors('items.0.target');
});

it('refuses external addresses that are not http(s) or a portal path', function () {
    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.headers.update', 'mitglieder'), [
        'items' => json_encode([menuRow(['label' => 'Böse', 'target' => 'external', 'url' => 'javascript:alert(1)'])]),
    ])->assertSessionHasErrors('items.0.url');
});

it('refuses entries that belong to another menu area', function () {
    $foreign = \App\Modules\WebControl\Models\MenuItem::query()->where('area', 'vorstand')->value('id');

    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.headers.update', 'mitglieder'), [
        'items' => json_encode([menuRow(['id' => $foreign, 'label' => 'Fremd', 'target' => 'group'])]),
    ])->assertSessionHasErrors('items.0.id');
});

it('does not change a menu when the item list is missing', function () {
    $before = \App\Modules\WebControl\Models\MenuItem::query()->where('area', 'mitglieder')->count();

    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.headers.update', 'mitglieder'), [])
        ->assertSessionHasErrors('items');

    expect(\App\Modules\WebControl\Models\MenuItem::query()->where('area', 'mitglieder')->count())->toBe($before);
});

it('keeps the hierarchy when a menu is saved unchanged', function () {
    $menu = app(\App\Modules\WebControl\Services\WebMenu::class);

    $before = $menu->editorRows('konto');
    $shape = fn (array $rows): array => array_map(fn (array $row): array => [$row['label'], $row['depth']], $rows);

    // Vorbedingung: der Startinhalt hat Untereinträge (Mein Profil steht unter Profil)
    expect($shape($before))->toContain(['Mein Profil', 1]);

    $payload = array_map(fn (array $row): array => ['id' => $row['id'], 'depth' => $row['depth'], 'label' => $row['label'], 'target' => $row['target'], 'url' => $row['url'], 'active' => $row['active']], $before);

    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.headers.update', 'konto'), ['items' => json_encode($payload)])
        ->assertRedirect();

    expect($shape($menu->editorRows('konto')))->toBe($shape($before));
});

it('keeps an entry that is moved out of a removed group', function () {
    // Startinhalt: „Profil“ ist ein oberster Sammelpunkt im Menü Konto, „Mein Profil“ sein erster Untereintrag.
    $parent = \App\Modules\WebControl\Models\MenuItem::query()->where('area', 'konto')->where('label', 'Profil')->whereNull('parent_id')->firstOrFail();
    $child = \App\Modules\WebControl\Models\MenuItem::query()->where('parent_id', $parent->id)->orderBy('position')->firstOrFail();

    // Die Gruppe wird entfernt; der Eintrag darunter bleibt, wird aber oberste Ebene.
    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.headers.update', 'konto'), [
        'items' => json_encode([
            menuRow(['id' => $child->id, 'label' => $child->label, 'target' => 'route:'.$child->route.($child->fragment ? '#'.$child->fragment : '')]),
        ]),
    ])->assertRedirect();

    expect(\App\Modules\WebControl\Models\MenuItem::query()->find($parent->id))->toBeNull()
        ->and(\App\Modules\WebControl\Models\MenuItem::query()->find($child->id)?->parent_id)->toBeNull();
});

it('lists external connections under Bereiche', function () {
    HeaderLink::query()->create(['label' => 'Umfragen', 'url' => 'https://umfragen.example.org', 'position' => 1, 'active' => true]);

    $this->actingAs(wcUser(RoleKey::Administration))->get(route('web-control.areas.index'))
        ->assertOk()
        ->assertSee('Externe Anbindungen')
        ->assertSee('Umfragen')
        ->assertSee('Bereiche des Portals');
});

it('hides inactive header links', function () {
    HeaderLink::query()->create(['label' => 'Umfragen', 'url' => 'https://umfragen.example.org', 'position' => 1, 'active' => false]);

    $this->get('/')->assertOk()->assertDontSee('https://umfragen.example.org', false);
});

it('refuses unsafe link addresses', function () {
    $this->actingAs(wcUser(RoleKey::Administration))
        ->post(route('web-control.areas.connections.store'), ['label' => 'Böse', 'url' => 'javascript:alert(1)', 'position' => 0])
        ->assertSessionHasErrors('url');

    expect(HeaderLink::query()->where('label', 'Böse')->exists())->toBeFalse();
});

/** @return array<string, mixed> */
function footerRow(array $overrides = []): array
{
    return array_merge(['id' => null, 'depth' => 0, 'label' => 'Eintrag', 'target' => 'group', 'url' => '', 'active' => true], $overrides);
}

it('shows the footer columns and their links, and hides inactive ones', function () {
    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.footer.update'), [
        'items' => json_encode([
            footerRow(['label' => 'Hilfe']),
            footerRow(['depth' => 1, 'label' => 'Häufige Fragen', 'target' => 'external', 'url' => '/faq']),
            footerRow(['depth' => 1, 'label' => 'Versteckt', 'target' => 'external', 'url' => '/versteckt', 'active' => false]),
            footerRow(['label' => 'Leer']),
        ]),
    ])->assertRedirect(route('web-control.footer.edit'));

    auth()->logout();

    $this->get('/')->assertOk()->assertSee('Hilfe')->assertSee('/faq')->assertDontSee('/versteckt')->assertDontSee('Leer');
});

it('refuses a footer top row that is a link instead of a column', function () {
    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.footer.update'), [
        'items' => json_encode([footerRow(['label' => 'Kein Spaltentitel', 'target' => 'external', 'url' => '/faq'])]),
    ])->assertSessionHasErrors('items.0.target');
});

it('hides a footer link to a page the visitor may not see', function () {
    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.footer.update'), [
        'items' => json_encode([
            footerRow(['label' => 'Intern']),
            footerRow(['depth' => 1, 'label' => 'Vorstand intern', 'target' => 'route:board.overview']),
            footerRow(['depth' => 1, 'label' => 'Kontakt', 'target' => 'route:portal.contact']),
        ]),
    ])->assertRedirect();

    auth()->logout();

    $this->get('/')->assertOk()->assertDontSee('Vorstand intern')->assertSee('Kontakt');
});

it('hides an inactive header entry with its sub-entries', function () {
    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.headers.update', 'mitglieder'), [
        'items' => json_encode([
            menuRow(['label' => 'Versteckter Punkt', 'target' => 'external', 'url' => 'https://versteckt.example.org', 'active' => false]),
            menuRow(['label' => 'Sichtbarer Punkt', 'target' => 'external', 'url' => 'https://sichtbar.example.org']),
        ]),
    ])->assertRedirect();

    $this->actingAs(wcUser(RoleKey::Member))->get(route('member.home'))
        ->assertOk()
        ->assertSee('Sichtbarer Punkt')
        ->assertDontSee('versteckt.example.org');
});

it('locks an area for everyone except the administration', function () {
    $this->actingAs(wcUser(RoleKey::Administration))
        ->put(route('web-control.areas.update'), ['kind' => 'area', 'key' => 'vorstand', 'locked' => '1'])
        ->assertRedirect(route('web-control.areas.index'));

    $this->actingAs(wcUser(RoleKey::BoardMember))->get(route('board.overview'))
        ->assertForbidden()
        ->assertSee('Bereich gesperrt');

    // Die Administration umgeht die Sperre (hier zusätzlich mit Vorstandsrolle, damit die Seite selbst erreichbar ist)
    $this->actingAs(wcUser(RoleKey::Administration, RoleKey::BoardMember))->get(route('board.overview'))->assertOk();

    expect(WebLock::query()->where('kind', 'area')->where('key', 'vorstand')->exists())->toBeTrue();
});

it('locks a single page and hides it from the navigation', function () {
    $this->actingAs(wcUser(RoleKey::Administration))
        ->put(route('web-control.areas.update'), ['kind' => 'page', 'key' => 'membership.*', 'locked' => '1']);

    $board = wcUser(RoleKey::BoardMember);

    $this->actingAs($board)->get(route('membership.index'))->assertForbidden()->assertSee('Seite gesperrt');
    expect(collect(PortalNavigation::pages(PortalAreas::Vorstand, $board))->pluck('label')->all())->not->toContain('Mitgliedschaften');
});

it('does not accept locks for pages or areas outside the catalog', function () {
    $this->actingAs(wcUser(RoleKey::Administration))
        ->put(route('web-control.areas.update'), ['kind' => 'area', 'key' => 'admins', 'locked' => '1'])
        ->assertSessionHasErrors('key');

    expect(WebLock::query()->count())->toBe(0);
});

it('never locks the administration role', function () {
    $this->actingAs(wcUser(RoleKey::Administration))
        ->put(route('web-control.settings.login-locks'), ['roles' => ['administration']])
        ->assertSessionHasErrors('roles.0');

    expect(WebLock::query()->where('kind', 'role')->exists())->toBeFalse();
});

it('refuses logins for a locked role and ends its open sessions', function () {
    $team = wcUser(RoleKey::Team);

    $this->actingAs(wcUser(RoleKey::Administration))
        ->put(route('web-control.settings.login-locks'), ['roles' => ['team']])
        ->assertRedirect(route('web-control.settings'));

    auth()->logout();

    $this->post('/login', ['email' => $team->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($team)->get(route('account.home'))->assertForbidden()->assertSee('Zugriff derzeit gesperrt');
});

it('puts the portal into maintenance: only the administration can log in', function () {
    $admin = wcUser(RoleKey::Administration);
    $member = wcUser(RoleKey::Member);

    $this->actingAs($admin)->put(route('web-control.settings.maintenance'), [
        'active' => '1',
        'message' => 'Wartung bis 18 Uhr.',
    ])->assertRedirect(route('web-control.settings'));

    expect(app(WebSettings::class)->maintenanceActive())->toBeTrue();

    auth()->logout();

    $this->get('/')->assertStatus(503)->assertSee('Wartung bis 18 Uhr.');

    $this->post('/login', ['email' => $member->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($admin);
    $this->get('/')->assertOk();

    $this->actingAs($admin)->put(route('web-control.settings.maintenance'), ['active' => '0']);

    expect(app(WebSettings::class)->maintenanceActive())->toBeFalse();
});

it('shows the default maintenance text when no message is entered', function () {
    $this->actingAs(wcUser(RoleKey::Administration))->put(route('web-control.settings.maintenance'), ['active' => '1', 'message' => '']);

    auth()->logout();

    $this->get('/')->assertStatus(503)->assertSee(WebSettings::DEFAULT_MAINTENANCE_MESSAGE);
});
