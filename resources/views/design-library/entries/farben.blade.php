@php
    // Hex-Werte und Namen hier von Hand parallel zu resources/css/vdbs/tokens.css gepflegt (wie die
    // Schlüssellisten schon zuvor) - die Karten unten brauchen den Code auch als Text, nicht nur als
    // var()-Hintergrund, und ein CSS-Custom-Property lässt sich serverseitig nicht auslesen.
    $primitive = [
        'Marke' => [
            'gruen' => ['#24f09b', 'Markengrün'],
            'gruen-dunkel' => ['#087749', 'Grün dunkel'],
            'gruen-dunkler' => ['#06683f', 'Grün dunkler'],
            'gruen-hell' => ['#e9fdf5', 'Grün hell'],
            'gruen-leuchtend' => ['#2de095', 'Grün leuchtend'],
            'gruen-pastell' => ['#92f8cd', 'Grün pastell'],
            'ink' => ['#211f2b', 'Ink'],
            'weiss' => ['#ffffff', 'Weiß'],
            'off-white' => ['#fdfcf9', 'Porcelain'],
            'lila' => ['#3c005a', 'Lila'],
            'lila-hover' => ['#250038', 'Lila Hover'],
            'lila-hell' => ['#ebe5ef', 'Lila hell'],
            'marine' => ['#3c005a', 'Marine (= Lila)'],
        ],
        'Grau' => [
            'grau-hell' => ['#ffffff', 'White'],
            'grau-linie' => ['#e8e8e8', 'Alabaster Grey'],
            'grau-rahmen' => ['#666666', 'Dim Grey'],
            'grau-text' => ['#222222', 'Carbon Black'],
        ],
        'Status' => [
            'fehler' => ['#b42318', 'Fehler'],
            'fehler-dunkel' => ['#8f1a10', 'Fehler dunkel'],
            'fehler-hell' => ['#fde8e6', 'Fehler hell'],
            'fehler-leuchtend' => ['#ff8a80', 'Fehler leuchtend'],
            'warnung-hell' => ['#fff4d6', 'Warnung hell'],
            'warnung-rand' => ['#8a5a00', 'Warnung Rand'],
            'warnung-text' => ['#6b4500', 'Warnung Text'],
            'warnung-leuchtend' => ['#ffd36b', 'Warnung leuchtend'],
        ],
        'Dark Mode' => [
            'graphit-950' => ['#121416', 'Graphit 950 (Seite)'],
            'graphit-900' => ['#1b1e21', 'Graphit 900 (Karte/Kopf-Fuß)'],
            'graphit-800' => ['#25292d', 'Graphit 800 (erhöhte Fläche)'],
            'graphit-750' => ['#2d3135', 'Graphit 750 (deaktiviert)'],
            'graphit-700' => ['#343a40', 'Graphit 700 (Trennlinie)'],
            'graphit-500' => ['#80888e', 'Graphit 500 (Rahmen)'],
            'graphit-400' => ['#9aa1a6', 'Graphit 400 (gedämpfte Schrift)'],
            'nebel' => ['#f1f4f2', 'Nebel (Text)'],
            'gruen-nacht' => ['#128253', 'Grün Nacht'],
            'gruen-nacht-text' => ['#1ab876', 'Grün Nacht Text'],
            'lila-nacht' => ['#aa3edf', 'Lila Nacht'],
            'lila-nacht-hover' => ['#881fbd', 'Lila Nacht Hover'],
            'lila-nacht-text' => ['#c16cec', 'Lila Nacht Text'],
            'lila-nacht-text-hover' => ['#d08ff1', 'Lila Nacht Text Hover'],
        ],
        'Gruppenfarben' => [
            'group-1' => ['#52bdf2', 'Hellblau'],
            'group-2' => ['#ffcb1f', 'Gelb'],
            'group-3' => ['#0a7fa0', 'Petrol'],
            'group-4' => ['#f76ca3', 'Rosa'],
            'group-5' => ['#d93425', 'Rot'],
            'group-6' => ['#f5912b', 'Orange'],
        ],
    ];
    // Namen seit der Umbenennung auf die Corporate-Design-Vorgabe (2026-12-20, siehe docs/36_TOKENS.md).
    $semantic = [
        'Flächen' => ['color-background', 'color-surface', 'bg-band', 'color-surface-mint', 'bg-header-footer', 'color-secondary', 'color-primary', 'color-primary-hover', 'bg-media', 'bg-danger'],
        'Status-Flächen' => ['bg-error-soft', 'bg-warning-soft'],
        'Rahmen und Akzente' => ['color-border', 'color-border-input', 'border-error', 'border-warning', 'border-success', 'accent-info', 'accent-success', 'accent-warning'],
        'Gruppen' => ['group-1', 'group-2', 'group-3', 'group-4', 'group-5', 'group-6'],
    ];
    $text = ['color-text', 'color-text-muted', 'color-link', 'color-link-hover', 'text-error', 'text-success', 'text-warning', 'text-on-dark', 'color-on-secondary', 'color-on-primary', 'text-on-danger', 'text-org'];
@endphp

<p>Die Tokens haben drei Ebenen: <strong>Primitive</strong> (die festen Werte, nur dort stehen Farbcodes), <strong>Semantik</strong> (Rollen, verweisen nur auf Primitive) und lokale <strong>Komponenten-Variablen</strong>. Der Dark Mode überschreibt nur die Semantik. Details: <code>docs/36_TOKENS.md</code>, Quelle: <code>resources/css/vdbs/tokens.css</code>.</p>

<x-vdbs.feedback.alert variant="info">Im Code nur semantische Tokens verwenden, nie Primitive oder Farbcodes. Schrift auf hellem Markengrün (<code>--color-secondary</code>) ist Ink, Schrift auf dem dunklen Aktionslila (<code>--color-primary</code>) ist Weiß. Ein Test (<code>TokensTest</code>) prüft das. Alle Bausteine der Farbrollen-Korrektur (2026-12-20) zusammen: <a href="{{ route('design-library.show', 'markenauftritt') }}">Markenauftritt</a>.</x-vdbs.feedback.alert>

<h2>Primitive · die festen Werte</h2>
@foreach ($primitive as $group => $swatches)
    <h3>{{ $group }}</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(9rem,1fr));gap:var(--space-3)">
        @foreach ($swatches as $key => [$hex, $name])
            <div style="border:1px solid var(--color-border-input)">
                <div style="height:5rem;background:var(--color-{{ $key }})"></div>
                <div style="padding:var(--space-2);background:var(--color-surface)">
                    <strong style="display:block;font-family:monospace">{{ strtoupper(ltrim($hex, '#')) }}</strong>
                    <span style="color:var(--color-text-muted);font-size:var(--font-size-small)">{{ $name }}</span>
                </div>
            </div>
        @endforeach
    </div>
@endforeach

<h2>Semantik · Rollen im Code</h2>
@foreach ($semantic as $group => $keys)
    <h3>{{ $group }}</h3>
    <div style="display:flex;flex-wrap:wrap;gap:var(--space-4)">
        @foreach ($keys as $token)
            <div><div style="width:6rem;height:3rem;background:var(--{{ $token }});border:1px solid var(--color-border-input)"></div><code>--{{ $token }}</code></div>
        @endforeach
    </div>
@endforeach

<h3>Schrift</h3>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(14rem,1fr));gap:var(--space-3)">
    @foreach ($text as $token)
        @php $dark = in_array($token, ['text-on-dark', 'color-on-secondary', 'color-on-primary', 'text-on-danger'], true); $bg = match ($token) { 'text-on-dark' => 'bg-header-footer', 'color-on-secondary' => 'color-secondary', 'color-on-primary' => 'color-primary', 'text-on-danger' => 'bg-danger', default => 'color-background' }; @endphp
        <div style="background:var(--{{ $bg }});color:var(--{{ $token }});padding:var(--space-3);border:1px solid var(--color-border)"><strong>Aa</strong> <code style="color:inherit">--{{ $token }}</code></div>
    @endforeach
</div>

<h2>Aktion und Markengrün</h2>
<p>Die primäre Aktion (Buttons, Login, Pfeilflächen) nutzt Lila mit weißer Schrift (Farbrollen-Korrektur 2026-12-20, vorher dunkles Grün). Das helle Markengrün bleibt für Titel-/Statement-Flächen und Akzente mit Ink-Schrift; Grün ist zusätzlich über <code>tone="green"</code> weiterhin als eigenständig wählbare Button-Tonfarbe verfügbar.</p>
<div style="display:flex;gap:var(--space-4);flex-wrap:wrap">
    <x-vdbs.actions.button>Aktion (Lila)</x-vdbs.actions.button>
    <x-vdbs.actions.button tone="green">Aktion (Grün, explizit)</x-vdbs.actions.button>
    <div class="vdbs-on-brand" style="background:var(--color-secondary);padding:var(--space-3)"><x-vdbs.actions.button>Auf Markengrün</x-vdbs.actions.button></div>
</div>
