<x-vdbs.feedback.alert variant="info">Diese Seite zeigt die mit der Farbrollen-Korrektur (2026-12-20) geänderten Bausteine zusammen an einem Ort. Die vollständigen Token-Listen stehen weiterhin unter <a href="{{ route('design-library.show', 'farben') }}">Farben &amp; semantische Tokens</a> und <a href="{{ route('design-library.show', 'buttons') }}">Buttons</a>.</x-vdbs.feedback.alert>

<h2>Kopfzeile</h2>
<p>Zeile 1 (<code>.vdbs-header__top</code>) mit lila Fläche (<code>--bg-header-footer</code>) und weißem statt farbigem Logo. Statische Vorschau mit den echten Klassen aus <code>x-vdbs.navigation.portal-header</code>; ohne IDs/Zustände, damit sie nicht mit der echten Kopfzeile dieser Seite kollidiert.</p>
<header class="vdbs-header" style="border:1px solid var(--border-default)">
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

<h2>Logo</h2>
<p>Weißes Logo ausschließlich auf dunklen/lila Flächen, farbige Fassung ausschließlich auf hellen Flächen (Druck, Zertifikate). Keine zusätzliche weiße Logo-Box mehr hinter dem weißen Logo.</p>
<div style="display:flex;flex-wrap:wrap;gap:var(--space-4)">
    <div style="background:var(--bg-page);border:1px solid var(--border-default);padding:var(--space-4);display:flex;align-items:center;gap:var(--space-2)">
        <img src="{{ asset('images/brand/vdbs-bildmarke-breit.png') }}" alt="VDBS e. V. (farbig)" height="40">
    </div>
    <div style="background:var(--bg-header-footer);border:1px solid var(--border-default);padding:var(--space-4);display:flex;align-items:center;gap:var(--space-2)">
        <img src="{{ asset('images/brand/vdbs-bildmarke-breit-weiss.png') }}" alt="VDBS e. V. (weiß)" height="40">
    </div>
</div>

<h2>Farbrollen</h2>
<p>Lila ist die sichtbare Markenfarbe (primäre Aktion, Links, Kopfzeile). Grün ist auf Statusfarbe, Titel-/Statement-Flächen und eine eigenständig wählbare, nicht voreingestellte Button-Tonfarbe reduziert.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(14rem,1fr));gap:var(--space-3)">
    <div style="background:var(--bg-action);color:var(--text-on-action);padding:var(--space-3);border:1px solid var(--border-default)"><strong>Primäre Aktion</strong><br><code style="color:inherit">--bg-action</code></div>
    <div style="background:var(--bg-page);color:var(--text-link);padding:var(--space-3);border:1px solid var(--border-default)"><strong>Textlink</strong><br><code style="color:inherit">--text-link</code></div>
    <div style="background:var(--bg-header-footer);color:var(--on-dark-fg);padding:var(--space-3);border:1px solid var(--border-default)"><strong>Kopfzeile</strong><br><code style="color:inherit">--bg-header-footer</code></div>
    <div style="background:var(--bg-brand);color:var(--text-on-brand);padding:var(--space-3);border:1px solid var(--border-default)"><strong>Titel-/Statement-Fläche</strong><br><code style="color:inherit">--bg-brand</code></div>
    <div style="background:var(--bg-page);color:var(--text-success);padding:var(--space-3);border:1px solid var(--border-default)"><strong>Erfolgsstatus</strong><br><code style="color:inherit">--text-success</code></div>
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
