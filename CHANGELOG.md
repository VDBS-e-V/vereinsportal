# Changelog

Alle wesentlichen Änderungen am Vereinsportal werden in dieser Datei dokumentiert.

Das Format orientiert sich an Keep a Changelog. Releases verwenden Semantic Versioning.

## [Unreleased]

### Added

- Zentrale selektive Abmeldung: anbindende Anwendungen (z. B. MethodenMatrix) können die Browser-Sitzung zur Auswahl weiterer abzumeldender Anwendungen und der Portal-Websitzung ins Portal leiten, ohne fremde Tokens oder nicht ausgewählte Anwendungen zu widerrufen (VP-03, Doc 72)
- Zentraler Qualifikationskatalog für Teamende: Anlegen/Deaktivieren im Katalog, Zuweisen/Entziehen je Person auf der Einarbeitungsseite, stabile UUID je Qualifikation, Audit-Protokoll (VP-01, Doc 82)
- OIDC-Scopes `qualifications` (Nutzer-Claim) und `qualifications.catalog.read` (neuer Endpunkt `GET /api/v1/qualifications` für den gesamten Katalog) für angebundene Systeme (VP-02, Doc 82)
- Briefvorlagen aus Word mit Platzhaltern, Wenn-/Ohne-Blöcken, Platzhalterliste und sieben Beispielvorlagen (Docs 77, 78)
- Vorstandssitzungen: Planung, Tagesordnung, Anwesenheit, Protokoll, Anhänge, nummerierte Beschlüsse, Kalender-Abo (.ics), abschaltbare Einladungen, externe Gäste mit automatischer Löschung (Docs 79, 80)
- Allgemeines Aufgabensystem mit Projekten, eigenen Spalten, Kanban- und Listenansicht, Labels, Unteraufgaben, Anhängen, Vorlagen, Kommentaren und persönlichen E-Mail-Erinnerungen (Doc 81)
- Kanban-Tafel als Baustein des Designsystems (`kanban`, `kanban-column`, `kanban-card`)
- Überlaufmenü („…“) im Kopfbereich bei mehr als acht Einträgen
- Lückenschließung Pakete A–K: Feedback, SSO/OIDC, Anträge, Verteiler, Honorarvertrag, Release-Skripte (Docs 67, 75)
- SSO/OIDC: „nonce“ und „auth_time“ im ID-Token werden jetzt dem konkreten Autorisierungscode zugeordnet statt nur (Client, Nutzer); `auth_time` bleibt beim Einlösen eines Refresh-Tokens erhalten, statt bei jeder Token-Ausstellung auf „jetzt“ zurückgesetzt zu werden (Doc 72, MethodenMatrix-Vertrag Punkt VP-05)
- SSO/OIDC: `/oauth/userinfo` hat jetzt getrennte Ratenbegrenzungs-Kontingente je (Anbindung, Konto), je Anbindung insgesamt und je IP-Adresse für Anfragen ohne gültigen Bearer-Token, statt eines pauschalen Kontingents je Konto, das sich alle Anbindungen desselben Kontos teilten (Doc 72, MethodenMatrix-Vertrag Punkt VP-05)
- Baseline für die statische Analyse (`phpstan-baseline.neon`) und Ausnahmeliste für `npm audit` (`scripts/npm-audit-allowlist.json`)
- Web Content Library und versioniertes Designsystem als Entwicklungsreferenz
- Repository-Standards für Branching, CODEOWNERS und Zusammenarbeit
- gehärtete CI mit PHP-, MySQL-, Node-, Pest-, Pint- und Build-Prüfungen
- automatisierte Composer-, npm-, Dependency-, Secret- und CodeQL-Sicherheitschecks
- gruppierte Dependabot-Updates und Release-Notes-Konfiguration

### Changed

- Corporate Design 2026-12: neue Markenfarben (Lila/Grün/Neutral-Farbfamilien des neuen Styleguides, inkl. neu
  abgestimmter Dark-Mode-Töne), NeulandFont zusätzlich zu Lato für Hero-/Kampagnentitel (Lato jetzt auch mit
  Kursiv-Schnitt), neue Logo-Dateien (`public/images/brand/`); E-Mail-Vorlagen und der Briefkopf für gedruckte
  Kostenvoranschläge (`vdbs-briefkopf.jpg`) bleiben bewusst unverändert (Docs 36)
- Farbrollen korrigiert: Lila ist die im Portal sichtbare Markenfarbe (Standard-Button, Links, Login,
  primäre Aktion), Grün bleibt Statusfarbe (Erfolg) sowie eigenständig wählbare, nicht voreingestellte
  Button-Tonfarbe; Kopfzeile (Zeile 1) jetzt mit lila/dunkler Fläche (im Dunkelmodus Graphit) und weißem
  statt farbigem Logo, ohne die bisherige weiße Logo-Box (Doc 36)
- Design-Bibliothek: neuer Sammel-Eintrag „Markenauftritt” zeigt Kopfzeile, Logo, Hintergründe, Farbrollen,
  Buttons, Schrift und Fußzeile der Lila-Korrektur an einem Ort; veraltete Grün-Beschreibung im Eintrag
  „Farben & semantische Tokens” korrigiert und fehlende Lila-Primitive (`lila-hover`, `lila-nacht-hover`,
  `lila-nacht-text-hover`) ergänzt
- Graustufen-Palette neu aufgebaut: White/Porcelain/Alabaster Grey/Dim Grey/Carbon Black ersetzt die
  bisherigen Grauwerte für Seitenhintergrund, Kartenflächen, Rahmen und gedämpfte Schrift (mehr statt
  weniger Kontrast, siehe Docs 36); Primitive-Ansicht in der Design-Bibliothek zeigt jetzt für alle Gruppen
  Farbkarten mit Hex-Code und Namen
- Corporate-Design-Vorgabe (Demokratiebildungsverein) vollständig umgesetzt: Links bleiben Grün, Grau-Rollen
  korrigiert, Überschriften (nur Display/H1) in Lila, neue Button-Rolle „Aktivierend” (Mint/Lila), Fußzeile
  in Lila mit neuem weißen Logo, neue Komponenten Wissensbox/Reflexionsbox/Markierungsfläche, fluide
  Schriftgrößen-Skala (`clamp()`), neue Abstandsstufe 128 px, semantische Tokens auf die Vorgabe-Namen
  umbenannt (`--color-primary`, `--color-background`, `--color-text`, `--color-border`/`-input`, …), siehe
  Docs 36 für alle Einzelentscheidungen und die Namenstabelle. Offen: Lato Semibold fehlt in der
  bereitgestellten Schriftdatei (kein künstlicher Schriftschnitt), Navigation bleibt bei Medium (500).
- Druckoptimierung (Kap. 12 der Corporate-Design-Vorgabe): Print-Stylesheet biegt alle Flächen-/
  Markenfarben auf Weiß/Schwarz um, blendet Navigation und Bedienelemente aus und sorgt für sinnvolle
  Seitenumbrüche (Docs 36)
- Texteditor: eigene Knöpfe zum Einfügen von Wissensbox, Reflexionsbox, Statement-Karte und Markierungsfläche
  (Mint/Lila) in formatierte Texte; serverseitige Bereinigung (`RichText`) lässt dafür `div`/`span`/`p`/`h3`
  jetzt ausschließlich mit genau diesen festen VDBS-Klassen zu, jeder andere class-Wert wird weiterhin
  entfernt (Doc 57)
- Gemeinsame Umgestaltung auf die Corporate-Design-Vorgabe abgeschlossen: alle 95 Komponenten aller elf
  Design-Pakete unter `/design/pakete` stehen jetzt auf „Fertig” (Doc 36)
- Gruppenfarben entfernt: Gruppen-Marke, Chips, Quick-Link-Kacheln und Kategorie-Badges (damit auch die frei
  wählbaren Aufgaben-Label-Farben im Tasks-Modul) stehen nicht mehr in sechs eigenen Farben, sondern
  einheitlich in der Markenfarbe Lila; Gruppen bleiben weiterhin über Form und Zahl der Gruppen-Marke
  unterscheidbar (Doc 36)
- SSO/OIDC: Rollen- und Kontofreigabe einer Anbindung wird nicht mehr nur beim Anmelden geprüft, sondern bei jedem Aufruf von `/oauth/userinfo` und bei jeder Tokenausstellung (auch über das Refresh-Token); ein Rollenentzug, eine Kontosperrung oder eine nachträglich verengte Rollenauswahl wirkt damit beim nächsten Abruf statt erst beim Ablauf des Tokens
- „Ihre Aufgaben“ von der öffentlichen Startseite ins Konto und in die Bereichsübersichten verschoben; neuer Bereich „Aufgaben“
- Vorstandsaufgaben ziehen per Migration ins Projekt „Vorstand“ um (Tabellen `board_tasks` und `board_task_user` entfallen; vorher Datenbank sichern)
- CI prüft die Design-Bibliothek mit `design:check`
- Neue Abhängigkeit `phpoffice/phpword` (braucht `ext-gd`)
- Entwicklungsmodell auf kurze Pull-Request-Branches direkt nach `main` vereinheitlicht
- GitHub Actions auf feste Commit-SHAs gepinnt
- PR- und Issue-Templates an aktuelle QA-, Security- und Datenschutzregeln angepasst

### Security

- `phpseclib/phpseclib` auf 3.0.58 (PKSA-h7cz-q7zq-mdkt)
- `tinymce` GHSA-mf2p-h6hf-fcwm begründet freigegeben (Plugin `media` wird nicht geladen)
- minimale Workflow-Berechtigungen und nicht persistierte Checkout-Credentials dokumentiert
- öffentliche Security-Issues klar von vertraulichen Vulnerability Reports getrennt
