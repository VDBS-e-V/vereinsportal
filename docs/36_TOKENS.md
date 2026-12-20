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

- **Aktion:** `--bg-action` ist Lila (`--color-lila`, im Dark Mode `--color-lila-nacht` - heller, sonst zu wenig
  Kontrast zur dunklen Seite), `--text-on-action` ist Weiß, Hover `--bg-action-hover`. Primäre und tertiäre Buttons,
  Login und Pfeilflächen der Teaser nutzen es; ebenso `--text-link`/`--text-link-hover` (Standardfarbe für Links).
- **Markengrün:** `--bg-brand` bleibt das helle Grün; Schrift darauf ist immer Ink (`--text-on-brand`), nie Weiß.
  Grün ist seit der Farbrollen-Korrektur (s. u.) nur noch Statusfarbe (Erfolg) sowie Hintergrund von Titel-/
  Statement-Flächen und eigenständig wählbare, nicht voreingestellte Button-Tonfarbe (`tone="green"`).
- **Flächen mit eigener Farbe:** `--on-dark-*` (Lila, Ink, Bild) und `--on-brand-*` (helles Grün) gelten in beiden Themes
  unverändert; die Button-Kontexte (`.vdbs-on-dark`, `.vdbs-on-brand`) bauen darauf auf.
- **Status:** Schrift, Fläche, Rand und Akzent je Zustand (`--text-error`, `--bg-error-soft`, `--border-warning`, …);
  Hinweise und Badges nutzen nur diese. Im Dark Mode stehen die hellen Varianten bereit.
- **Gruppenfarben:** `--group-1..6` mit der Schrift `--text-on-group-light/-dark`.
- **Formen:** Radius 0, nur `--radius-full` für Pills und Avatare. Eckig ist die Portal-Abweichung vom Styleguide.
- **Größen:** `--size-touch` (44 px) für alle Bedienelemente, `--border-width`, `--border-width-strong`, `--focus-width`.
- **Ebenen:** `--z-raised`, `--z-overlay`, `--z-link`, `--z-dropdown`, `--z-sticky`.
- **Breiten:** Container `narrow/medium/default/wide`, `--gutter`; Breakpoints als Zahlen in `--bp-*` (in Media Queries
  nicht verwendbar, dort steht der Wert, z. B. 1100 px für die Navigation).
- **Dark Mode:** neutrales Graphit (`--color-graphit-*`: Seite 950, Karte 900, erhöht 800) ohne Lila-Stich; Lila und Grün sind nur Akzente (`--color-gruen-nacht*`, `--color-lila-nacht*`). Rahmen `--border-input` ist `--color-graphit-500` (mind. 3:1 gegen alle dunklen Flächen, Abweichung vom Styleguide). Entwurf und Werte: `docs/60_BUTTONS_KRITERIEN.md`.
- **Corporate Design 2026-12:** Primitiv-Werte stammen jetzt aus dem neuen VDBS-Styleguide (Dezember 2026, löst das
  vorherige Markenpaket v7.2/Farbsystem v6.0 ab). Neues Primitiv `--color-off-white` (`--bg-page`); Karten
  (`--bg-surface`) bleiben bewusst reines Weiß, um sich davon abzuheben. Night-Töne (`--color-gruen-nacht*`,
  `--color-lila-nacht*`) wurden auf den neuen Farbton verschoben, dabei Helligkeit/Kontrast gezielt neu austariert
  (`scripts/token_contrast.py`, `button_contrast.py`, `form_contrast.py` und `DarkModeTokensTest.php` geprüft). Neues
  Typografie-Primitiv `--font-family-display` (NeulandFont) ausschließlich für `--font-size-display`
  (Hero-/Kampagnentitel, Fehlerseiten-Titel) - reguläre Überschriften bleiben Lato.
- **Farbrollen-Korrektur (2026-12-20):** Die vom Styleguide so benannten Farbwelten "Primär" (Mint-Grün) und
  "Sekundär" (Lila) werden in der Anwendung genau umgekehrt eingesetzt: Lila ist die im Portal sichtbare
  Markenfarbe (Schrift, Flächen, Standard-Button, Links), Grün bleibt nur noch Statusfarbe (Erfolg) sowie
  Hintergrund von Titel-/Statement-Flächen und eine eigenständig wählbare, nicht voreingestellte
  Button-Tonfarbe - analog zur selben Korrektur in MethodenMatrix (dortiges `docs/DECISIONS.md`, 2026-12-19).
  Betroffen: `--bg-action`/`--bg-action-hover`/`--text-link`/`--text-link-hover` (Hell **und** Dunkel, inkl.
  einer neuen, helleren Dunkel-Fläche `--color-lila-nacht` für `--bg-action`, da die helle Lila-Primitive zu
  wenig Kontrast zur dunklen Seite hätte), `--text-org` im Dark Mode (war inkonsistent noch grün, obwohl Hell
  schon auf Lila zeigte), der Standard-Button-Ton (`.vdbs-btn`/`<x-vdbs.actions.button>` ohne `tone`-Angabe:
  jetzt Lila statt Grün) sowie die lila Kopfzeile (Zeile 1) mit weißem statt farbigem Logo (neue Datei
  `vdbs-bildmarke-breit-weiss.png`, per Pillow aus der bestehenden Bildmarke erzeugt, keine neue Grafik) ohne
  die bisherige weiße Logo-Box; im Dark Mode nutzt die Kopfzeile weiterhin die neutrale Graphit-Fläche
  (`--bg-header-footer`), nicht Lila. `--bg-brand` (Titel-/Statement-Flächen) und die Statusfarben (Erfolg)
  bleiben bewusst unverändert grün. `scripts/token_contrast.py`/`form_contrast.py` erneut geprüft (0 Verstöße);
  `scripts/button_contrast.py` ist unabhängig davon bereits vor dieser Korrektur defekt (veraltete Rollen-/
  Formnamen, `KeyError: '--t-solid'`) und damit kein verlässlicher Prüfpfad. Design-Bibliothek: neuer
  Sammel-Eintrag `design-library/entries/markenauftritt.blade.php` (Kategorie Marken-Bausteine, Slug
  `markenauftritt`) zeigt Kopfzeile, Logo, Farbrollen, Buttons und Schrift dieser Korrektur an einem Ort;
  der bestehende Eintrag `farben.blade.php` war noch nicht angepasst (veraltete "Aktion und Markengrün"-
  Beschreibung, fehlende Lila-Primitive in der Farbliste) und wurde korrigiert.
- **Graustufen-Palette (2026-12-20):** Die vier hellen Grau-Primitive bekommen neue, als Skala benannte Werte
  (White/Porcelain/Alabaster Grey/Dim Grey/Carbon Black): `--color-grau-hell` bleibt `#ffffff` (White),
  `--color-off-white` (`--bg-page`) wird `#fdfcf9` statt `#faf8f5` (Porcelain), `--color-grau-linie`
  (`--border-default`) wird `#e8e8e8` statt `#d0ced3` (Alabaster Grey), `--color-grau-rahmen`
  (`--border-input`) wird `#666666` statt `#706d78` (Dim Grey), `--color-grau-text` (`--text-muted`) wird
  `#222222` statt `#5c5a65` (Carbon Black, deutlich dunkler und kontrastreicher). `--color-grau-band` und
  `--color-grau-deaktiviert` (eigene Rollen, nicht Teil dieser Skala) bleiben unverändert. Technische
  Variablennamen bleiben bestehen, nur die Werte ändern sich, um den Diff auf `tokens.css` zu begrenzen -
  die neuen Namen stehen als Kommentar und in der Design-Bibliothek. `scripts/token_contrast.py` und
  `form_contrast.py` erneut geprüft (0 Verstöße, `text-muted`/`border-input` jetzt mit mehr statt weniger
  Kontrast). Die Primitive-Ansicht in `/design/farben` zeigt jetzt für alle Primitiv-Gruppen (Marke, Grau,
  Status, Dark Mode, Gruppenfarben) Karten mit Farbfläche, Hex-Code und Namen statt kleiner Flächen mit nur
  dem Variablennamen.

## Neue Farbe hinzufügen

1. Als Primitive in Ebene 1 anlegen (`--color-…`, Alpha als `--alpha-…`).
2. Eine Rolle (Ebene 2) darauf zeigen lassen; bei Themen-Unterschied im Dark-Block **beider** Selektoren überschreiben.
3. Im Komponenten-CSS nur die Rolle verwenden.
4. `python scripts/token_contrast.py`, `button_contrast.py` und `form_contrast.py` laufen lassen; `vendor\bin\pest` prüft die Regeln.
