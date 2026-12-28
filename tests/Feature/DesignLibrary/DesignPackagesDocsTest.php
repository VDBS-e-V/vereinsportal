<?php

use App\Support\PortalAreas;
use App\Support\PortalNavigation;

beforeEach(function () {
    $this->withoutVite();
});

it('shows the guide only to people with the design permission', function () {
    $this->get(route('design-library.anleitung'))->assertRedirect(route('login'));
});

it('serves the documentation of the design packages to permitted people and shows every command of the tool', function () {
    $html = $this->actingAs(designViewer())->get(route('design-library.anleitung'))->assertOk()
        ->assertSee('Design-Pakete entwickeln')->assertSee('design:package')->assertSee('design:component')->assertSee('design:check')
        ->assertSee('--dry-run')->assertSee('design-packages:imports')->assertSee('@props', false)
        ->getContent();

    foreach (array_keys(Artisan::all()) as $command) {
        if (str_starts_with($command, 'design:')) {
            expect($html)->toContain($command);
        }
    }
});

it('belongs to the admins area like the rest of the design library', function () {
    expect(PortalNavigation::areaForRoute('design-library.anleitung'))->toBe(PortalAreas::Admins);
});
