# Web Controll (Bereich Admins)

Web Controll ist die Verwaltung der Webseite im Bereich **Admins**, nur für die Rolle Administration (Berechtigung `web.manage`).
Stand: Dezember 2026.

## Seiten

| Seite | Route | Inhalt |
|---|---|---|
| Headers | `/admins/web-control/headers` | Die Menüs im Kopfbereich (Zeile 2), je Menübereich ein Menü. Einträge mit Bezeichnung, Ziel, Ebene und Reihenfolge; Reihenfolge per Ziehen oder Schaltflächen. |
| Bereiche | `/admins/web-control/bereiche` | Die Bereiche in Zeile 1 (sperren), einzelne Seiten sperren und die externen Anbindungen (z. B. Nextcloud, Moodle), die in Zeile 1 nach den Bereichen stehen. |
| Footer | `/admins/web-control/footer` | Die Spalten und Links im Fußbereich, im selben Editor wie Headers: oberste Zeilen sind die Spalten (Überschriften), darunter die Links. |
| Einstellungen | `/admins/web-control/einstellungen` | Wartungsmodus, Anmeldesperren für Rollen, Betriebswerte (aus `docs/62_SYSTEMSTEUERUNG.md` übernommen), Testmail. |

Die Seite „Einstellungen“ war zuvor unter *System → Einstellungen*; sie ist dorthin verschoben. Die Seite „Headers“ hieß zuvor
„Headerlinks“ und war nur eine Liste mit Sperre je Seite; sie ist jetzt der Menü-Editor.

## Headers (Menü-Editor)

- **Liste der Menübereiche:** alle Bereiche des Portals mit Anzahl der Einträge. Ein Klick öffnet das Menü des Bereichs.
- **Einträge:** als Baum mit zwei Ebenen. Eine Zeile hat Bezeichnung (Anzeigename), Ziel, Sichtbarkeit („Im Menü anzeigen“).
- **Ziel:**
  - *Seite* aus dem Katalog (`PortalNavigation`), auch mit Anker (z. B. FAQ),
  - *Externe Adresse* (http(s)-Adresse oder Pfad wie `/kontakt`),
  - *Sammelpunkt* ohne eigenes Ziel; er führt zu seinem ersten sichtbaren Untereintrag.
- **Reihenfolge und Ebene:** Ziehen am Griff ⋮⋮, oder die Schaltflächen *Nach oben*, *Nach unten*, *Eine Ebene tiefer*,
  *Eine Ebene höher* (Tastatur). Ein Untereintrag gehört zum Eintrag darüber. Ein oberster Eintrag mit Untereinträgen wird
  mit ihnen verschoben.
- **Speichern:** Das Menü wird als Ganzes gespeichert. Die Ebenen leitet der Server aus der Reihenfolge ab.

### Berechtigungen (Entscheidung)

Ein Eintrag mit Seite übernimmt Berechtigung und Routenmuster **aus dem Katalog**. Im Editor lässt sich keine Berechtigung
frei wählen, daher kann ein Eintrag niemandem eine Seite zeigen, die er nicht sehen darf. Externe Adressen sind für alle
sichtbar, die den Bereich sehen. Ein Ziel, das nicht im Katalog steht (und Web-Controll-Seiten), wird abgewiesen.

Eine Seite, die im Katalog fehlt, erscheint nicht im Menü, damit kein toter Link entsteht.

### Startinhalt und Pflege

Die Menüs wurden einmal aus dem Katalog übernommen (Migration `2026_12_31_000003_create_web_menu_items`). Danach werden sie nur
noch in der Datenbank gepflegt. Neue Seiten erscheinen erst im Menü, wenn sie im Editor gewählt werden; der Katalog
(`PortalNavigation::catalog()`) bleibt die Quelle für Berechtigung und Routenmuster.

## Daten

Die Inhalte liegen in der Datenbank (Migrationen `2026_12_31_*`):

- `web_menu_items`: Menüeinträge je Bereich (`area`), Elternteil (`parent_id`), Position, Bezeichnung, Seite (`route`, `fragment`)
  oder externe Adresse (`url`), `hidden_if` (Berechtigung, bei der ein Sammelpunkt entfällt, z. B. Profil für Schulkonten), aktiv.
- `web_header_links`: externe Anbindungen (Zeile 1, nach den Bereichen). Tabellenname aus der ersten Fassung beibehalten.
- Der Footer liegt im selben Baum wie die Menüs, mit dem Schlüssel `footer` in `web_menu_items`. Migration
  `2026_12_31_000004` übernimmt die bisherigen Footer-Links und entfernt die Tabelle `web_footer_links`.
- `web_locks`: Sperren mit Art (`area`, `page`, `role`) und Schlüssel. Bereiche: Bereichswert aus `PortalAreas`; Seiten: Routenmuster (`match`)
  aus dem Katalog; Rollen: Rollenschlüssel.
- `web_settings`: Schlüssel-Wert-Paare, z. B. `maintenance.active` (`1`/`0`) und `maintenance.message`.

Die Startwerte für Footer und Anbindungen stammen aus `config/portal.php`. Die Konfiguration bleibt als Rückfall für Fehlerseiten
(`safe`), die keine Datenbank lesen. Fehlerseiten zeigen das Menü aus dem Katalog.

## Regeln

- **Administration:** umgeht Bereichs- und Seitensperren sowie den Wartungsmodus. Sie kann nicht gesperrt werden.
- **Nicht sperrbar:** Start, Konto und Admins (Bereiche) sowie die Seiten von Web Controll selbst.
- **Wartungsmodus:** Alle außer der Administration sehen eine Wartungsseite (HTTP 503). Anmelden (`login`, `two-factor.*`, `logout`)
  bleibt erreichbar; die Anmeldung anderer Konten wird abgewiesen.
- **Anmeldesperre für Rollen:** Wer eine gesperrte Rolle hat, kann sich nicht anmelden. Eine bestehende Sitzung wird bei der nächsten
  Anfrage mit einer Sperrseite (403) beendet.
- **Durchsetzung:** `App\Modules\WebControl\Http\Middleware\EnforceWebLocks` (letzte Middleware im Web-Stapel) prüft jede Anfrage,
  auch direkte Adressen. Der Kopfbereich blendet gesperrte Einträge aus (`PortalNavigation`).
- **Zwei Wartungsarten:** Der Schalter unter *Admins → System → Aufgaben* (`artisan down`) bleibt für Updates und Migrationen bestehen und greift vor Web Controll. Der Wartungsmodus hier ist der fachliche Schalter für Betrieb und Umbau der Webseite; beide sind unabhängig.
- **Protokoll:** Jede Änderung wird im Protokoll festgehalten (Ereignis `web.content_changed`, ohne Adressen oder Texte).

## Code

- Modul `app/Modules/WebControl/` (Modelle `MenuItem`, `HeaderLink`, `WebLock`, `WebSetting`; Dienste `WebMenu`,
  `WebSettings`, `WebLocks`, `WebContent`; Middleware; Controller; Anfragen `MenuRequest`, `LinkRequest`).
- Menü-Editor (für Headers und Footer): `HeaderMenuController`, `FooterMenuController`, gemeinsame Ansicht
  `resources/views/web-control/menu-editor.blade.php` mit Zeilen `web-control/headers/_row.blade.php`. Skript
  `resources/js/web-control-menu-editor.js`, Stil `resources/css/vdbs/components/web-control/menu-editor.css`.
- Kopfbereich: `PortalNavigation::pages()` liest das Menü aus `WebMenu`; `PortalNavigation::routeDefinition()` liefert die
  Berechtigung einer Seite aus dem Katalog.
- Katalog der sperrbaren Einträge: `App\Modules\WebControl\Support\LockCatalog`.
- Ansichten: `resources/views/web-control/`.
- Tests: `tests/Feature/WebControl/WebControlTest.php`.
