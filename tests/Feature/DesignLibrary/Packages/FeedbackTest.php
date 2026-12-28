<?php

use Illuminate\Support\Facades\Blade;

/** Paket "Rückmeldung": Gerüst. design:component hängt je Komponente einen Test an. */

it('renders feedback danger-zone with its class, the slot and the default variant', function () {
    $html = Blade::render('<x-vdbs.feedback.danger-zone>Inhalt</x-vdbs.feedback.danger-zone>');

    expect($html)->toContain('vdbs-danger-zone')->toContain('vdbs-danger-zone--default')->toContain('Inhalt');
});

it('falls back to the default variant for unknown values of feedback danger-zone', function () {
    expect(Blade::render('<x-vdbs.feedback.danger-zone variant="gibt-es-nicht">x</x-vdbs.feedback.danger-zone>'))->toContain('vdbs-danger-zone--default');
});
