<p>Paket <strong>Karten</strong> · <code>&lt;x-vdbs.cards.quick-links&gt;</code> mit <code>&lt;x-vdbs.cards.quick-link&gt;</code></p>

<h2>Standard</h2>
<div class="vdbs-library-demo">
    <x-vdbs.cards.quick-links label="Schnellzugriff">
        <x-vdbs.cards.quick-link label="Über das Portal" href="#" :tone="4" />
        <x-vdbs.cards.quick-link label="Zugang zum Portal" href="#" :tone="1" />
        <x-vdbs.cards.quick-link label="Mein Konto" href="#" :tone="3" icon="user" />
        <x-vdbs.cards.quick-link label="Hilfe" href="#" :tone="6" icon="info" />
    </x-vdbs.cards.quick-links>
</div>
<p>Die Gruppenfarbe (<code>tone</code> 1–6) ist nur ein Akzent; Schrift auf Gruppenfarben ist immer Ink.</p>

<h2>Variante <code>solid</code></h2>
<p>Ganze Kachel in der Gruppenfarbe. Die Schrift ist Ink, bei den Gruppen 3 und 5 weiß. Gruppenfarben sind nur für
Kategorien/Diagramme vorgesehen (siehe tokens.css) - für gleichrangige, nicht-kategoriale Schnellzugriffe (z. B.
direkt unter dem Hero der Startseite) bleibt <code>tone</code> daher leer: alle Kacheln teilen sich dann die
einheitliche Markenfläche (Corporate Design 2026).</p>
<div class="vdbs-library-demo">
    <x-vdbs.cards.quick-links label="Schnellzugriff (einheitlich)" variant="solid">
        <x-vdbs.cards.quick-link label="Über das Portal" href="#" />
        <x-vdbs.cards.quick-link label="Zugang zum Portal" href="#" />
        <x-vdbs.cards.quick-link label="Mein Konto" href="#" />
        <x-vdbs.cards.quick-link label="Hilfe" href="#" />
    </x-vdbs.cards.quick-links>
</div>

<h2>Variante <code>solid</code> mit Gruppenfarbe (für Kategorien, nicht für die Startseite)</h2>
<div class="vdbs-library-demo">
    <x-vdbs.cards.quick-links label="Schnellzugriff (farbig)" variant="solid">
        <x-vdbs.cards.quick-link label="Über das Portal" href="#" :tone="3" />
        <x-vdbs.cards.quick-link label="Zugang zum Portal" href="#" :tone="5" />
        <x-vdbs.cards.quick-link label="Mein Konto" href="#" :tone="1" />
        <x-vdbs.cards.quick-link label="Hilfe" href="#" :tone="6" />
    </x-vdbs.cards.quick-links>
</div>
