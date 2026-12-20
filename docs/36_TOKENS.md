# Tokensystem

Quelle: `resources/css/vdbs/tokens.css`. Anzeige in der Design-Bibliothek: `/design/farben`.

## Ebenen

| Ebene | Namen | Regel |
|---|---|---|
| 1. Primitive | `--color-*`, `--alpha-*` | die festen Werte; **nur hier** stehen Farbcodes |
| 2. Semantik | `--bg-*`, `--text-*`, `--border-*`, `--accent-*`, `--group-*`, `--on-dark-*`, `--on-brand-*`, `--scrim-*` | Rollen im Code; verweisen **nur auf Primitive** |
| 3. Komponente | z. B. `--btn-bg`, `--credit-bg`, `--tone` | lokale Variablen in den Komponenten-CSS; verweisen auf Semantik |

Der Dark Mode (`[data-theme="dark"]` und `prefers-color-scheme`) überschreibt nur Semantik, nie Primitive.
Die beiden Blöcke müssen identisch bleiben.

## Entscheidungen

- **Aktion:** `--color-primary` ist Lila (`--color-lila`, im Dark Mode `--color-lila-nacht` - heller, sonst zu wenig
  Kontrast zur dunklen Seite), `--color-on-primary` ist Weiß, Hover `--color-primary-hover`. Primäre und tertiäre Buttons,
  Login und Pfeilflächen der Teaser nutzen es; ebenso `--color-link`/`--color-link-hover` (Standardfarbe für Links).
- **Markengrün:** `--color-secondary` bleibt das helle Grün; Schrift darauf ist immer Ink (`--color-on-secondary`), nie Weiß.
  Grün ist seit der Farbrollen-Korrektur (s. u.) nur noch Statusfarbe (Erfolg) sowie Hintergrund von Titel-/
  Statement-Flächen und eigenständig wählbare, nicht voreingestellte Button-Tonfarbe (`tone="green"`).
- **Flächen mit eigener Farbe:** `--on-dark-*` (Lila, Ink, Bild) und `--on-brand-*` (helles Grün) gelten in beiden Themes
  unverändert; die Button-Kontexte (`.vdbs-on-dark`, `.vdbs-on-brand`) bauen darauf auf.
- **Status:** Schrift, Fläche, Rand und Akzent je Zustand (`--text-error`, `--bg-error-soft`, `--border-warning`, …);
  Hinweise und Badges nutzen nur diese. Im Dark Mode stehen die hellen Varianten bereit.
- **Gruppenfarben:** `--group-1..6` mit der Schrift `--text-on-group-light/-dark`. Seit der Entscheidung vom
  2026-12-20 (siehe unten) zeigen alle sechs Rollen einheitlich auf `--color-primary`/`--color-on-primary`
  (Markenfarbe Lila), statt je Gruppe eine eigene Farbe zu tragen. Die sechs primitiven Gruppenfarben
  (`--color-group-1..6`) bestehen unverändert fort, dienen aber nur noch als Akzentfarben für
  `--accent-info`/`--accent-warning` sowie für Diagramme.
- **Formen:** Radius 0, nur `--radius-full` für Pills und Avatare. Eckig ist die Portal-Abweichung vom Styleguide.
- **Größen:** `--size-touch` (44 px) für alle Bedienelemente, `--border-width`, `--border-width-strong`, `--focus-width`.
- **Ebenen:** `--z-raised`, `--z-overlay`, `--z-link`, `--z-dropdown`, `--z-sticky`.
- **Breiten:** Container `narrow/medium/default/wide`, `--gutter`; Breakpoints als Zahlen in `--bp-*` (in Media Queries
  nicht verwendbar, dort steht der Wert, z. B. 1100 px für die Navigation).
- **Dark Mode:** neutrales Graphit (`--color-graphit-*`: Seite 950, Karte 900, erhöht 800) ohne Lila-Stich; Lila und Grün sind nur Akzente (`--color-gruen-nacht*`, `--color-lila-nacht*`). Rahmen `--color-border-input` ist `--color-graphit-500` (mind. 3:1 gegen alle dunklen Flächen, Abweichung vom Styleguide). Entwurf und Werte: `docs/60_BUTTONS_KRITERIEN.md`.
- **Corporate Design 2026-12:** Primitiv-Werte stammen jetzt aus dem neuen VDBS-Styleguide (Dezember 2026, löst das
  vorherige Markenpaket v7.2/Farbsystem v6.0 ab). Neues Primitiv `--color-off-white` (`--color-background`); Karten
  (`--color-surface`) bleiben bewusst reines Weiß, um sich davon abzuheben. Night-Töne (`--color-gruen-nacht*`,
  `--color-lila-nacht*`) wurden auf den neuen Farbton verschoben, dabei Helligkeit/Kontrast gezielt neu austariert
  (`scripts/token_contrast.py`, `button_contrast.py`, `form_contrast.py` und `DarkModeTokensTest.php` geprüft). Neues
  Typografie-Primitiv `--font-family-display` (NeulandFont) ausschließlich für `--font-size-display`
  (Hero-/Kampagnentitel, Fehlerseiten-Titel) - reguläre Überschriften bleiben Lato.
- **Farbrollen-Korrektur (2026-12-20):** Die vom Styleguide so benannten Farbwelten "Primär" (Mint-Grün) und
  "Sekundär" (Lila) werden in der Anwendung genau umgekehrt eingesetzt: Lila ist die im Portal sichtbare
  Markenfarbe (Schrift, Flächen, Standard-Button, Links), Grün bleibt nur noch Statusfarbe (Erfolg) sowie
  Hintergrund von Titel-/Statement-Flächen und eine eigenständig wählbare, nicht voreingestellte
  Button-Tonfarbe - analog zur selben Korrektur in MethodenMatrix (dortiges `docs/DECISIONS.md`, 2026-12-19).
  Betroffen: `--color-primary`/`--color-primary-hover`/`--color-link`/`--color-link-hover` (Hell **und** Dunkel, inkl.
  einer neuen, helleren Dunkel-Fläche `--color-lila-nacht` für `--color-primary`, da die helle Lila-Primitive zu
  wenig Kontrast zur dunklen Seite hätte), `--text-org` im Dark Mode (war inkonsistent noch grün, obwohl Hell
  schon auf Lila zeigte), der Standard-Button-Ton (`.vdbs-btn`/`<x-vdbs.actions.button>` ohne `tone`-Angabe:
  jetzt Lila statt Grün) sowie die lila Kopfzeile (Zeile 1) mit weißem statt farbigem Logo (neue Datei
  `vdbs-bildmarke-breit-weiss.png`, per Pillow aus der bestehenden Bildmarke erzeugt, keine neue Grafik) ohne
  die bisherige weiße Logo-Box; im Dark Mode nutzt die Kopfzeile weiterhin die neutrale Graphit-Fläche
  (`--bg-header-footer`), nicht Lila. `--color-secondary` (Titel-/Statement-Flächen) und die Statusfarben (Erfolg)
  bleiben bewusst unverändert grün. `scripts/token_contrast.py`/`form_contrast.py` erneut geprüft (0 Verstöße);
  `scripts/button_contrast.py` ist unabhängig davon bereits vor dieser Korrektur defekt (veraltete Rollen-/
  Formnamen, `KeyError: '--t-solid'`) und damit kein verlässlicher Prüfpfad. Design-Bibliothek: neuer
  Sammel-Eintrag `design-library/entries/markenauftritt.blade.php` (Kategorie Marken-Bausteine, Slug
  `markenauftritt`) zeigt Kopfzeile, Logo, Farbrollen, Buttons und Schrift dieser Korrektur an einem Ort;
  der bestehende Eintrag `farben.blade.php` war noch nicht angepasst (veraltete "Aktion und Markengrün"-
  Beschreibung, fehlende Lila-Primitive in der Farbliste) und wurde korrigiert.
- **Graustufen-Palette (2026-12-20):** Die vier hellen Grau-Primitive bekommen neue, als Skala benannte Werte
  (White/Porcelain/Alabaster Grey/Dim Grey/Carbon Black): `--color-grau-hell` bleibt `#ffffff` (White),
  `--color-off-white` (`--color-background`) wird `#fdfcf9` statt `#faf8f5` (Porcelain), `--color-grau-linie`
  (`--color-border`) wird `#e8e8e8` statt `#d0ced3` (Alabaster Grey), `--color-grau-rahmen`
  (`--color-border-input`) wird `#666666` statt `#706d78` (Dim Grey), `--color-grau-text` (`--color-text-muted`) wird
  `#222222` statt `#5c5a65` (Carbon Black, deutlich dunkler und kontrastreicher). `--color-grau-band` und
  `--color-grau-deaktiviert` (eigene Rollen, nicht Teil dieser Skala) bleiben unverändert. Technische
  Variablennamen bleiben bestehen, nur die Werte ändern sich, um den Diff auf `tokens.css` zu begrenzen -
  die neuen Namen stehen als Kommentar und in der Design-Bibliothek. `scripts/token_contrast.py` und
  `form_contrast.py` erneut geprüft (0 Verstöße, `text-muted`/`border-input` jetzt mit mehr statt weniger
  Kontrast). Die Primitive-Ansicht in `/design/farben` zeigt jetzt für alle Primitiv-Gruppen (Marke, Grau,
  Status, Dark Mode, Gruppenfarben) Karten mit Farbfläche, Hex-Code und Namen statt kleiner Flächen mit nur
  dem Variablennamen.

- **Corporate-Design-Vorgabe (2026-12-20, vollständige Umsetzung):** Nach Prüfung der hochgeladenen
  Markenrichtlinie ("Demokratiebildungsverein") gegen den damaligen Stand wurden zwei direkte Widersprüche
  sowie zehn weitere Lücken mit Entscheidungsoptionen vorgelegt; alle wurden vom Projektverantwortlichen
  entschieden und umgesetzt:
  1. Links bleiben Grün (nicht Lila) - Korrektur der Farbrollen-Entscheidung vom selben Morgen.
  2. Grau-Primitiv-Rollen korrigiert: `--color-text-muted` zeigt auf Dim Grey (666666, "sekundäre
     Textinformation" laut Vorgabe), nicht mehr auf Carbon Black (222222); Carbon Black bleibt als Primitiv
     ohne semantische Rolle (Standardschrift nutzt weiterhin `--color-ink`).
  3. Rand-Rollen: Vorgabe kennt nur eine Rand-Farbe (Alabaster Grey E8E8E8); ein Test ergab jedoch einen
     WCAG-Verstoß (1,2:1 statt mind. 3:1) für Formularrahmen. Nach Rückfrage: zwei Rand-Rollen bleiben -
     `--color-border` (dekorativ, Alabaster Grey) und `--color-border-input` (funktional, Dim Grey, hält
     3:1 gegen die Fläche).
  4. `--color-heading` (Lila) neu eingeführt, aber bewusst nur für Display/H1 verdrahtet
     (`resources/css/vdbs/base.css`, `error-page.css`); H2-H4 bleiben Ink.
  5. Neue Button-Rolle „Aktivierend" (`--btn-activating-*`, CSS-Klasse `.vdbs-btn--activating`, Blade-Variante
     `variant="activating"`): Mint-Fläche mit Lila-Schrift. Im Dark Mode keine Lila/Mint-Kombination
     erreicht 4,5:1 (Lila auf Nacht-Grün nur 3,24:1), daher dort bewusste Abweichung auf die bereits
     geprüfte `--night-green-solid`-Familie (Weiß auf Grün) statt der Vorgabe-Farbkombination.
  6. Fußzeile auf Lila/Dunkellila umgestellt (`components/navigation/footer.css` nutzt jetzt
     On-Dark-Semantik statt Seiten-Semantik), neues weißes Logo `vdbs-logo-weiss.png` (alphakanalerhaltend
     aus der bestehenden Bildmarke erzeugt).
  7. Zwei neue Inhaltskomponenten: Wissensbox (`--color-surface-mint`-Fläche, grüne Überschrift über
     `--text-success`, damit der Dark Mode automatisch den richtigen Grünton erbt) und Reflexionsbox
     (`--color-surface-purple`-Fläche, Lila-Überschrift, Prompt-Variante in NeulandFont) - registriert in der
     Design-Bibliothek unter `wissens-und-reflexionsboxen`.
  9. Schriftgrößen-Skala auf `clamp()` umgestellt (fluide Werte zwischen 400 px und 1280 px Viewportbreite
     gemäß der Vorgabe-Tabelle Mobil/Desktop); neuer Alias `--font-size-button`.
  10. Neue Abstandsstufe `--space-14` (128 px).
  11. Neue Komponente „Markierungsfläche" (`<x-vdbs.content.highlight>`, zwei Töne Mint/Lila, gekippte
      Darstellung als bewusst statisches Gestaltungselement ohne Reduced-Motion-Sonderfall), neue Tokens
      `--bg-highlight(-alt)`/`--text-on-highlight(-alt)`.
  12. **Token-Umbenennung auf die Vorgabe-Namen**, siehe eigener Abschnitt unten.
  Ausgenommen blieb die Schriftschnitt-Vorgabe „Lato Semibold" (Punkt 8): die bereitgestellte Schriftdatei
  enthält diesen Schnitt nicht, ein künstlich erzeugter Schnitt ist laut Vorgabe ausdrücklich untersagt;
  Navigation bleibt vorerst bei Lato Medium (500), bis eine echte Semibold-Datei vorliegt.
  `scripts/token_contrast.py`/`form_contrast.py` nach jedem Schritt geprüft (0 Verstöße);
  `scripts/button_contrast.py` bleibt unabhängig davon defekt (s. o.).

## Token-Umbenennung auf die Vorgabe-Namen (2026-12-20)

Die semantischen Tokens (Ebene 2) wurden mechanisch auf die in der Corporate-Design-Vorgabe wörtlich
genannten Namen umbenannt (Entscheidung 12, s. o.), nur die Namen - Werte und Verweise auf Primitive bleiben
unverändert. Betroffen: `resources/css/vdbs/tokens.css` (alle drei Theme-Blöcke), rund 110 weitere CSS-/
Blade-/Python-Dateien sowie die Kontrast-Skripte. Zwei Rollen wurden dabei bewusst anders benannt als die
Vorgabe, weil das Portal (anders als die Vorgabe) zwei Rand-Rollen braucht (s. Entscheidung 3 oben):

| Bisheriger Name | Neuer Name |
|---|---|
| `--bg-action` / `--bg-action-hover` | `--color-primary` / `--color-primary-hover` |
| `--text-on-action` | `--color-on-primary` |
| `--bg-brand` | `--color-secondary` |
| `--text-on-brand` | `--color-on-secondary` |
| `--bg-page` | `--color-background` |
| `--bg-surface` | `--color-surface` |
| `--text-default` | `--color-text` |
| `--text-muted` | `--color-text-muted` |
| `--border-default` | `--color-border` |
| `--border-input` | `--color-border-input` (neu, Vorgabe kennt nur eine Rand-Rolle) |
| `--text-heading` | `--color-heading` |
| `--text-link` / `--text-link-hover` | `--color-link` / `--color-link-hover` |
| `--bg-surface-purple` | `--color-surface-purple` |
| `--bg-accent-soft` | `--color-surface-mint` |

Ältere Abschnitte dieser Datei, die noch die linke Spalte nennen, beschreiben den Stand **vor** dieser
Umbenennung; die beschriebenen Entscheidungen und Werte gelten unverändert fort, nur unter neuem Namen.

- **Druckoptimierung (2026-12-20, Kap. 12 der Vorgabe):** Neuer Abschnitt „4. DRUCK” in `tokens.css`
  (`@media print`) biegt die Flächen-/Markenrollen zentral auf Weiß/Schwarz um (weißer Papierhintergrund,
  schwarze Fließtexte, keine vollflächigen Marken-/Status-Hintergründe), statt jede Komponente einzeln zu
  überschreiben - wirkt automatisch auf alle Komponenten über die Kaskade. Dünne Akzent-/Rahmenfarben
  (Status, Gruppen) bleiben erhalten (keine vollflächigen Hintergründe, dienen der inhaltlichen Hierarchie).
  Struktur (Navigation/Bedienelemente ausblenden, Seitenumbrüche, keine Schatten):
  `resources/css/vdbs/components/layout/print.css`.

- **`--font-size-h5` (2026-12-20):** zusätzliche, kleinere Überschriftenebene (16px Mobil / 18px Desktop,
  gleiche `clamp()`-Methodik wie die übrigen Stufen), nicht Teil der Corporate-Design-Vorgabe - auf Wunsch
  ergänzt, weil die Hauptnavigation der Kopfzeile (`.vdbs-header__links--large`) mit `--font-size-h4`
  (20/22px) zu groß wirkte.

- **Gemeinsame Umgestaltung abgeschlossen (2026-12-20, `/design/pakete`):** Alle 95 Komponenten aller elf
  Pakete auf „Fertig” gesetzt (`php artisan design:status`), nachdem die Corporate-Design-Vorgabe
  vollständig umgesetzt war. Die globale Umbenennung der Tokens, die neue Farb-/Typografie-/Abstandsskala
  und die Druckoptimierung wirken über die Kaskade automatisch auf jede Komponente; zusätzlich wurde vor
  dem Setzen des Stands noch einmal gezielt geprüft (je Komponenten-CSS): keine Farbcodes außerhalb von
  `tokens.css`, keine primitiven Tokens außerhalb der erlaubten Semantik-Namen, keine verbotenen
  Gestaltungsmittel (Verlauf, Weichzeichner, übermäßige Schatten - die wenigen gefundenen `linear-gradient`-
  Stellen sind funktional: Skeleton-Schimmer, Fortschrittsbalken, Bild-Abdunklung im Hero, der
  Mehrfachauswahl-Hack bei `<select multiple>`), keine veralteten Token-Namen mehr. Einzige offene Punkte
  bleiben die an anderer Stelle dokumentierten: fehlende Lato-Semibold-Schriftdatei (Navigation bleibt bei
  Medium/500) und die noch nicht entschiedene Frage, ob Kartentitel Lila statt Ink sein sollen.

- **Gruppenfarben entfernt, einheitlich Lila (2026-12-20):** Auf ausdrücklichen Wunsch werden die sechs
  Gruppenfarben nicht mehr zur Unterscheidung von Bereichen, Kategorien und Aufgaben-Labels verwendet; alle
  Stellen, die bisher `--group-1..6` einsetzten, zeigen jetzt einheitlich auf `--color-primary`/
  `--color-on-primary` (Markenfarbe Lila, je Theme automatisch die passende, bereits geprüfte Stufe).
  Betroffen (rein über die Tokens, keine Blade-/CSS-Strukturänderung nötig): Gruppen-Marke
  (`x-vdbs.data.group-mark`, Form und Zahl bleiben die einzige Unterscheidung je Gruppe, wie schon zuvor
  dokumentiert), Chip mit `group`-Farbe, Quick-Link-Kacheln (`tone` 1–6, Varianten `default` und `solid`),
  Kategorie-Badges (`:category`) und darüber die frei wählbaren Aufgaben-Label-Farben im Tasks-Modul
  („Farbe 1“…„Farbe 6“ sehen jetzt alle gleich aus - bewusst in Kauf genommen, siehe Issue #80-Folgeentscheidung).
  Die sechs primitiven Gruppenfarben (`--color-group-1..6`) bleiben unverändert bestehen, werden aber nur noch
  für `--accent-info`/`--accent-warning` und Diagramme verwendet. Kontrastprüfung unverändert grün
  (`token_contrast.py`: `text-on-group-light/-dark` testen jetzt effektiv dieselbe, bereits geprüfte Paarung
  wie `color-on-primary`/`color-primary`).

## Neue Farbe hinzufügen

1. Als Primitive in Ebene 1 anlegen (`--color-…`, Alpha als `--alpha-…`).
2. Eine Rolle (Ebene 2) darauf zeigen lassen; bei Themen-Unterschied im Dark-Block **beider** Selektoren überschreiben.
3. Im Komponenten-CSS nur die Rolle verwenden.
4. `python scripts/token_contrast.py`, `button_contrast.py` und `form_contrast.py` laufen lassen; `vendor\bin\pest` prüft die Regeln.
