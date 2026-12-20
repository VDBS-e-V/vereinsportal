<?php

/**
 * Schutz für das Tokensystem (resources/css/vdbs/tokens.css): Farbcodes nur dort, Komponenten nutzen nur
 * Semantik, der Dark Mode steht in beiden Blöcken identisch da und jede verwendete Variable ist definiert.
 */
function vdbsCssFiles(): array
{
    $root = resource_path('css/vdbs');
    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
        $path = str_replace('\\', '/', $file->getPathname());

        if (str_ends_with($path, '.css') && ! str_contains($path, '/_legacy/')) {
            $files[$path] = (string) preg_replace('~/\*.*?\*/~s', '', file_get_contents($path));
        }
    }

    return $files;
}

/**
 * Die Namen der echten Ebene-1-Primitive (--color-…, --alpha-…), gelesen aus dem mit "1. PRIMITIVE"
 * überschriebenen :root-Block in tokens.css. Seit der Umbenennung auf die Corporate-Design-Vorgabe
 * (2026-12-20) beginnen auch Ebene-2-Rollen mit "--color-" (z. B. --color-text, --color-background),
 * ein reiner Präfix-Vergleich kann Primitive und Semantik also nicht mehr unterscheiden - deshalb hier
 * die konkrete, aus der Quelle gelesene Namensliste statt eines Musters.
 */
function vdbsPrimitiveNames(): array
{
    $css = file_get_contents(resource_path('css/vdbs/tokens.css'));

    preg_match('/1\.\s*PRIMITIVE.*?\n:root\s*\{(.*?)\n\}/s', $css, $block);

    expect($block)->not->toBeEmpty('Primitive-Block in tokens.css nicht gefunden - Test-Regex veraltet?');

    preg_match_all('/^\s*(--[a-z0-9-]+)\s*:/m', $block[1], $names);

    return array_values(array_unique($names[1]));
}

it('keeps color codes in tokens.css only', function () {
    foreach (vdbsCssFiles() as $path => $css) {
        if (str_ends_with($path, '/vdbs/tokens.css')) {
            continue;
        }

        expect(preg_match('/#[0-9a-fA-F]{3,8}\b|\brgba?\(|\bhsla?\(/', $css))->toBe(0, "Farbcode in {$path}");
    }
});

it('lets components use semantic tokens only', function () {
    $primitives = vdbsPrimitiveNames();
    $pattern = '/var\((' . implode('|', array_map(fn (string $name): string => preg_quote($name, '/'), $primitives)) . ')\b/';

    foreach (vdbsCssFiles() as $path => $css) {
        if (str_ends_with($path, '/vdbs/tokens.css')) {
            continue;
        }

        $hit = preg_match($pattern, $css, $match);
        expect($hit)->toBe(0, $hit ? "Primitive {$match[1]} in {$path}" : "Primitive in {$path}");
    }
});

it('defines every referenced custom property', function () {
    $files = vdbsCssFiles();
    $all = implode("\n", $files);

    preg_match_all('/(--[a-z0-9-]+)\s*:/i', $all, $defined);
    preg_match_all('/var\((--[a-z0-9-]+)/i', $all, $used);

    // Tailwind-Theme-Variablen und Werte, die erst die Blade-Komponente per style-Attribut setzt
    $runtime = ['--tw-', '--code-length'];
    $missing = collect(array_unique($used[1]))
        ->reject(fn (string $name): bool => in_array($name, $defined[1], true) || collect($runtime)->contains(fn ($p) => str_starts_with($name, $p)))
        ->values()
        ->all();

    expect($missing)->toBe([]);
});

it('keeps the two dark mode blocks identical and semantic', function () {
    $css = vdbsCssFiles()[str_replace('\\', '/', resource_path('css/vdbs/tokens.css'))];

    preg_match('/:root\[data-theme="dark"\]\s*\{([^}]*)\}/', $css, $attribute);
    preg_match('/:root:not\(\[data-theme="light"\]\)\s*\{([^}]*)\}/', $css, $media);

    $normalize = fn (string $block): array => collect(preg_split('/;\s*/', trim($block)))->filter()->map(fn ($d) => preg_replace('/\s+/', ' ', trim($d)))->values()->all();

    $primitives = vdbsPrimitiveNames();
    $definesPrimitive = fn (string $block): bool => (bool) preg_match(
        '/^(' . implode('|', array_map(fn (string $name): string => preg_quote($name, '/'), $primitives)) . ')\s*:/m',
        $block
    );

    expect($attribute)->not->toBeEmpty()
        ->and($media)->not->toBeEmpty()
        ->and($normalize($attribute[1]))->toBe($normalize($media[1]))
        ->and($definesPrimitive($attribute[1]))->toBeFalse();
});

it('uses lila with white text as the action color', function () {
    $css = file_get_contents(resource_path('css/vdbs/tokens.css'));

    expect($css)
        ->toContain('--color-primary: var(--color-lila)')
        ->toContain('--color-on-primary: var(--color-weiss)');
});
