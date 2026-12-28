<p>Paket <strong>Navigation</strong> · <code>&lt;x-vdbs.navigation.portal-footer /&gt;</code></p>

<p>Der Fußbereich des Portals - Sie sehen ihn gerade live unten auf dieser Seite. Spalten aus
<code>config('portal.footer')</code> (Links, optional mit Icon), dazu eine feste Spalte „Diese Seite“
(Drucken, Darstellung wechseln, Zum Seitenanfang) und darunter Logo, Vereinsname und Claim.</p>

<p>Angemeldete Nutzerinnen und Nutzer mit der Berechtigung <code>design.view</code> sehen zusätzlich einen
Link zur Design-Bibliothek; ohne Anmeldung erscheint stattdessen ein Anmelden-Link.</p>

<p>Eingebunden einmal zentral in <code>resources/views/components/layouts/app.blade.php</code> - nicht in
einzelnen Seiten aufrufen. Das Attribut <code>safe="true"</code> (Fehlerseiten) liest weder Sitzung noch
Datenbank.</p>
