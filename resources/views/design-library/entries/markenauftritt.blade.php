<x-vdbs.feedback.alert variant="info">Diese Seite zeigt die mit der Farbrollen-Korrektur (2026-12-20) geänderten Bausteine zusammen an einem Ort: Kopf- und Fußzeile, Logo, Hintergründe, Farbrollen, Buttons und Schrift. Kopf- und Fußzeile dieser Seite selbst sind bereits die echten, aktuellen Komponenten (oben und ganz unten) – jede Seite der Anwendung nutzt dieselben. Die vollständigen Token-Listen stehen weiterhin unter <a href="{{ route('design-library.show', 'farben') }}">Farben &amp; semantische Tokens</a> und <a href="{{ route('design-library.show', 'buttons') }}">Buttons</a>.</x-vdbs.feedback.alert>

<h2>Kopfzeile</h2>
<p>Zeile 1 (<code>.vdbs-header__top</code>) mit lila Fläche (<code>--bg-header-footer</code>) und weißem statt farbigem Logo. Nachfolgend eine isolierte, statische Vorschau mit den echten Klassen aus <code>x-vdbs.navigation.portal-header</code> (ohne IDs/Zustände, damit sie nicht mit der echten, lebenden Kopfzeile oben auf dieser Seite kollidiert).</p>
<header class="vdbs-header" style="border:1px solid var(--color-border)">
    <div class="vdbs-header__top">
        <div class="vdbs-container vdbs-header__top-inner">
            <span class="vdbs-header__logo"><img src="{{ asset('images/brand/vdbs-bildmarke-breit-weiss.png') }}" alt="VDBS e. V." height="40"></span>
            <nav aria-label="Bereiche (Vorschau)">
                <ul class="vdbs-header__links vdbs-header__links--areas" style="display:flex;gap:var(--space-4);list-style:none;margin:0;padding:0">
                    <li><a href="#" aria-current="true">Vorstand</a></li>
                    <li><a href="#">Mitglieder</a></li>
                </ul>
            </nav>
        </div>
    </div>
    <div class="vdbs-container vdbs-header__main">
        <div class="vdbs-header__brand">
            <p class="vdbs-header__eyebrow">VDBS Portal</p>
            <p class="vdbs-header__title">Vorstand</p>
        </div>
        <nav class="vdbs-main-nav" aria-label="Seiten im Bereich (Vorschau)">
            <ul class="vdbs-header__links vdbs-header__links--large" style="display:flex;gap:var(--space-4);list-style:none;margin:0;padding:0">
                <li class="vdbs-main-nav__item is-active"><a href="#" aria-current="page">Übersicht</a></li>
                <li class="vdbs-main-nav__item"><a href="#">Protokolle</a></li>
            </ul>
        </nav>
    </div>
</header>

<h2>Hintergründe</h2>
<p>Die Seitenstruktur baut auf fünf Flächen-Rollen auf, vom neutralen Standard bis zur Markenfläche. Unverändert durch die Korrektur, hier zur Einordnung neben der lila Kopfzeile:</p>
<div style="display:flex;flex-direction:column;gap:var(--space-2)">
    <div style="background:var(--color-background);border:1px solid var(--color-border);padding:var(--space-3)"><code>--color-background</code> · Standard-Seitenhintergrund</div>
    <div style="background:var(--color-surface);border:1px solid var(--color-border);padding:var(--space-3)"><code>--color-surface</code> · Karten und Flächen über dem Seitenhintergrund</div>
    <div style="background:var(--bg-band);border:1px solid var(--color-border);padding:var(--space-3)"><code>--bg-band</code> · graues Band für Seitenabschnitte</div>
    <div style="background:var(--bg-header-footer);color:var(--on-dark-fg);border:1px solid var(--color-border);padding:var(--space-3)"><code style="color:inherit">--bg-header-footer</code> · Kopf-/Fußbereich (jetzt Lila, im Dark Mode Graphit)</div>
    <div style="background:var(--color-secondary);color:var(--color-on-secondary);border:1px solid var(--color-border);padding:var(--space-3)"><code style="color:inherit">--color-secondary</code> · Titel-/Statement-Flächen (weiterhin Grün)</div>
</div>

<h2>Logo</h2>
<p>Weißes Logo ausschließlich auf dunklen/lila Flächen, farbige Fassung ausschließlich auf hellen Flächen (Druck, Zertifikate). Keine zusätzliche weiße Logo-Box mehr hinter dem weißen Logo.</p>
<div style="display:flex;flex-wrap:wrap;gap:var(--space-4)">
    <div style="background:var(--color-background);border:1px solid var(--color-border);padding:var(--space-4);display:flex;align-items:center;gap:var(--space-2)">
        <img src="{{ asset('images/brand/vdbs-bildmarke-breit.png') }}" alt="VDBS e. V. (farbig)" height="40">
    </div>
    <div style="background:var(--bg-header-footer);border:1px solid var(--color-border);padding:var(--space-4);display:flex;align-items:center;gap:var(--space-2)">
        <img src="{{ asset('images/brand/vdbs-bildmarke-breit-weiss.png') }}" alt="VDBS e. V. (weiß)" height="40">
    </div>
</div>

<h2>Farbrollen</h2>
<p>Lila ist die sichtbare Markenfarbe (primäre Aktion, Überschriften, Kopf-/Fußzeile). Links bleiben bewusst Grün (Corporate-Design-Vorgabe 2026-12-20) - Grün ist sonst auf Statusfarbe, Titel-/Statement-Flächen und eine eigenständig wählbare, nicht voreingestellte Button-Tonfarbe reduziert.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(14rem,1fr));gap:var(--space-3)">
    <div style="background:var(--color-primary);color:var(--color-on-primary);padding:var(--space-3);border:1px solid var(--color-border)"><strong>Primäre Aktion</strong><br><code style="color:inherit">--color-primary</code></div>
    <div style="background:var(--color-background);color:var(--color-link);padding:var(--space-3);border:1px solid var(--color-border)"><strong>Textlink</strong><br><code style="color:inherit">--color-link</code></div>
    <div style="background:var(--bg-header-footer);color:var(--on-dark-fg);padding:var(--space-3);border:1px solid var(--color-border)"><strong>Kopfzeile</strong><br><code style="color:inherit">--bg-header-footer</code></div>
    <div style="background:var(--color-secondary);color:var(--color-on-secondary);padding:var(--space-3);border:1px solid var(--color-border)"><strong>Titel-/Statement-Fläche</strong><br><code style="color:inherit">--color-secondary</code></div>
    <div style="background:var(--color-background);color:var(--text-success);padding:var(--space-3);border:1px solid var(--color-border)"><strong>Erfolgsstatus</strong><br><code style="color:inherit">--text-success</code></div>
</div>

<h2>Buttons</h2>
<p>Standard-Tonfarbe ist jetzt Lila (keine Angabe nötig); Grün bleibt über <code>tone="green"</code> eigenständig wählbar.</p>
<div style="display:flex;gap:var(--space-4);flex-wrap:wrap;align-items:center">
    <div><x-vdbs.actions.button>Standard (Lila)</x-vdbs.actions.button><div><small>ohne <code>tone</code></small></div></div>
    <div><x-vdbs.actions.button tone="green">Grün (explizit)</x-vdbs.actions.button><div><small><code>tone="green"</code></small></div></div>
    <div><x-vdbs.actions.button variant="secondary">Sekundär (Lila)</x-vdbs.actions.button><div><small><code>variant="secondary"</code></small></div></div>
</div>

<h2>Schrift</h2>
<p style="font-family:var(--font-family-display);font-size:var(--font-size-display);margin:0">Hero-Titel</p>
<p style="font-family:var(--font-family-base);font-weight:var(--font-weight-bold);font-size:var(--font-size-h3);margin:var(--space-2) 0 0">Überschrift (Lato Bold)</p>
<p style="font-family:var(--font-family-base);margin:0">Fließtext in Lato Regular, für alle übrigen Texte der Anwendung.</p>

<h2>Fußzeile</h2>
<p>Jetzt Lila/Dunkellila mit weißer Schrift (Corporate-Design-Vorgabe 2026-12-20, vorher hell). Hover-Akzent ist Markenmint (10,5:1 Kontrast auf Lila). Statische Vorschau mit den echten Klassen aus <code>x-vdbs.navigation.portal-footer</code> (gekürzt auf zwei Spalten, ohne IDs/Zustände, damit sie nicht mit der echten Fußzeile ganz unten auf dieser Seite kollidiert).</p>
<footer class="vdbs-footer" style="border:1px solid var(--color-border)">
    <div class="vdbs-container">
        <div class="vdbs-footer__columns">
            <nav aria-label="Über uns (Vorschau)">
                <h2 class="vdbs-footer__heading">Über uns</h2>
                <ul class="vdbs-footer__list">
                    <li><a href="#">Verband</a></li>
                    <li><a href="#">Kontakt</a></li>
                </ul>
            </nav>
            <nav aria-label="Rechtliches (Vorschau)">
                <h2 class="vdbs-footer__heading">Rechtliches</h2>
                <ul class="vdbs-footer__list">
                    <li><a href="#">Impressum</a></li>
                    <li><a href="#">Datenschutz</a></li>
                </ul>
            </nav>
        </div>
        <div class="vdbs-footer__bottom">
            <img class="vdbs-footer__logo" src="{{ asset('images/brand/vdbs-logo-weiss.png') }}" alt="" width="64" height="64">
            <div>
                <p class="vdbs-footer__org">Verband für Demokratiebildung und Bibliotheken an Schulen e.&nbsp;V.</p>
                <p class="vdbs-footer__claim">Weil Schule uns alle angeht!</p>
            </div>
        </div>
    </div>
</footer>
