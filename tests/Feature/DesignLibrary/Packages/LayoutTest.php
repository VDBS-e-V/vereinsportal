<?php

use Illuminate\Support\Facades\Blade;

/** Paket "Layout": Gerüst. design:component hängt je Komponente einen Test an. */

it('renders layout panel with its class, the slot and the default variant', function () {
    $html = Blade::render('<x-vdbs.layout.panel>Inhalt</x-vdbs.layout.panel>');

    expect($html)->toContain('vdbs-panel')->toContain('vdbs-panel--default')->toContain('Inhalt');
});

it('falls back to the default variant for unknown values of layout panel', function () {
    expect(Blade::render('<x-vdbs.layout.panel variant="gibt-es-nicht">x</x-vdbs.layout.panel>'))->toContain('vdbs-panel--default');
});
