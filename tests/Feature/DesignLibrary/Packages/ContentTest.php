<?php

use Illuminate\Support\Facades\Blade;

/** Paket "Inhalte": Gerüst. design:component hängt je Komponente einen Test an. */

it('renders content highlight with its class, the slot and the default variant', function () {
    $html = Blade::render('<x-vdbs.content.highlight>Inhalt</x-vdbs.content.highlight>');

    expect($html)->toContain('vdbs-highlight')->toContain('vdbs-highlight--default')->toContain('Inhalt');
});

it('falls back to the default variant for unknown values of content highlight', function () {
    expect(Blade::render('<x-vdbs.content.highlight variant="gibt-es-nicht">x</x-vdbs.content.highlight>'))->toContain('vdbs-highlight--default');
});

it('renders content knowledge-box with its class, the slot and the default variant', function () {
    $html = Blade::render('<x-vdbs.content.knowledge-box>Inhalt</x-vdbs.content.knowledge-box>');

    expect($html)->toContain('vdbs-knowledge-box')->toContain('vdbs-knowledge-box--default')->toContain('Inhalt');
});

it('falls back to the default variant for unknown values of content knowledge-box', function () {
    expect(Blade::render('<x-vdbs.content.knowledge-box variant="gibt-es-nicht">x</x-vdbs.content.knowledge-box>'))->toContain('vdbs-knowledge-box--default');
});

it('renders content reflection-box with its class, the slot and the default variant', function () {
    $html = Blade::render('<x-vdbs.content.reflection-box>Inhalt</x-vdbs.content.reflection-box>');

    expect($html)->toContain('vdbs-reflection-box')->toContain('vdbs-reflection-box--default')->toContain('Inhalt');
});

it('falls back to the default variant for unknown values of content reflection-box', function () {
    expect(Blade::render('<x-vdbs.content.reflection-box variant="gibt-es-nicht">x</x-vdbs.content.reflection-box>'))->toContain('vdbs-reflection-box--default');
});
