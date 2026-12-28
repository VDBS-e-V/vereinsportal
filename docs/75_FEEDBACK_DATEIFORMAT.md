# 75 Feedback: Dateiformat für Import und Export

Stand: 2026-12-28. Diese Datei beschreibt das Format der Fragebogen-Dateien vollständig: Varianten, Gruppenpakete, alle Felder, alle Regeln und die Fehlermeldungen des Imports. Sie richtet sich an alle, die Dateien erzeugen oder von Hand schreiben. Für die Bedienung im Portal siehe `73_FEEDBACK_HANDBUCH.md`.

Beispieldateien zum Herunterladen und Ausprobieren stehen auf der Importseite des Portals:

- `beispiel-variante.json`: eine Variante für Schüler:innen mit fünf Fragen
- `beispiel-gruppenpaket.json`: ein Gruppenpaket mit zwei Varianten für Lehrkräfte

Die Quelldateien liegen unter `resources/feedback-beispiele/`. Beide Beispiele sind getestet und lassen sich unverändert importieren.

---

## 1. Zwei Dateiarten

| Art | Format-Kennung | Inhalt | Wann verwenden |
|---|---|---|---|
| Variante | `vdbs-feedback-form` | Eine Variante mit Titel, Einleitung und Fragen | Eine einzelne Fragebogen-Variante weitergeben oder als Vorlage nutzen |
| Gruppenpaket | `vdbs-feedback-bundle` | Alle Varianten einer Gruppe | Komplette Gruppe sichern, übertragen oder neu aufsetzen |

Beide Arten sind UTF-8 kodierte JSON-Dateien. Die Datei darf höchstens 512 KB groß sein. Eine Datei mit einer falschen Kennung wird abgelehnt, bevor irgendetwas geprüft wird.

---

## 2. Variante (`vdbs-feedback-form`)

### 2.1 Aufbau

```json
{
    "format": "vdbs-feedback-form",
    "version": 1,
    "audience": "students",
    "title": "Kurzfassung Rückmeldung",
    "intro": "Danke, dass du mitmachst.",
    "questions": [
        { "id": "f1", "type": "scale", "text": "Wie hat dir das Seminar gefallen?", "required": true, "steps": 5, "labels": ["gar nicht", "eher nicht", "teils, teils", "eher gut", "sehr gut"], "group": "Gesamteindruck" }
    ]
}
```

### 2.2 Kopfangaben

| Feld | Pflicht | Erlaubte Werte | Bedeutung |
|---|---|---|---|
| `format` | ja | genau `vdbs-feedback-form` | Erkennt die Datei als Variante |
| `version` | nein | `1` | Version des Formats. Derzeit nur 1 |
| `exportiert_am` | nein | Datum und Uhrzeit | Wird beim Export geschrieben und beim Import ignoriert |
| `audience` | ja, außer die Auswahl beim Import setzt die Gruppe | `students`, `teachers`, `team` | Gruppe der Variante: SuS, LuL oder Teamende |
| `title` | ja | Text, 1 bis 200 Zeichen | Name der Variante, z. B. „Kurzfassung“ |
| `intro` | nein | Text, höchstens 1.000 Zeichen | Einleitung über den Fragen |
| `questions` | ja | Liste mit 1 bis 40 Fragen | Die Fragen in der Reihenfolge der Datei |

### 2.3 Fragen

Jede Frage ist ein Objekt. Pflicht sind `id`, `type` und `text`. Alle anderen Angaben hängen vom Fragetyp ab (siehe Abschnitt 4).

| Feld | Pflicht | Regel |
|---|---|---|
| `id` | ja | 1 bis 20 Zeichen aus Buchstaben, Ziffern, `_` und `-`. In einer Datei eindeutig |
| `type` | ja | Ein Fragetyp aus Abschnitt 4 |
| `text` | ja | Nicht leer, höchstens 300 Zeichen |
| `hint` | nein | Kleiner Zusatz unter der Frage, höchstens 300 Zeichen |
| `required` | nein | `true` oder `false`. Standard `false` |
| `group` | nein | Name der Seite, auf der die Frage erscheint. Leer oder weggelassen = ohne Gruppe. Höchstens 100 Zeichen |
| `options` | bei Auswahl | Liste von Texten, 2 bis 12 Einträge, je höchstens 100 Zeichen |
| `display` | nein, bei Auswahl | `list` (untereinander) oder `dropdown` (Dropdown mit Suche). Standard `list` |
| `steps` | bei Skala | `4`, `5` oder `6`. Standard `5` |
| `labels` | nein, bei Skala | Liste von Texten. Entweder leer oder genau so viele wie `steps` |
| `preselect` | nein, bei Emoji | `true` oder `false`. Standard `false` |

Nicht genutzte Angaben darf man weglassen. Der Export lässt leere Angaben ganz weg.

---

## 3. Gruppenpaket (`vdbs-feedback-bundle`)

### 3.1 Aufbau

```json
{
    "format": "vdbs-feedback-bundle",
    "version": 1,
    "audience": "teachers",
    "variants": [
        {
            "title": "Rückmeldung Lehrkräfte",
            "intro": "Danke für Ihre Rückmeldung.",
            "questions": [
                { "id": "l1", "type": "scale", "text": "Wie gut war die Vorbereitung?", "required": true, "steps": 5, "group": "Organisation" }
            ]
        },
        {
            "title": "Kurzfassung Lehrkräfte",
            "questions": [
                { "id": "k1", "type": "short", "text": "Ein Wort zum Seminar" }
            ]
        }
    ]
}
```

### 3.2 Regeln

| Feld | Pflicht | Regel |
|---|---|---|
| `format` | ja | genau `vdbs-feedback-bundle` |
| `version` | nein | `1` |
| `audience` | ja, außer die Auswahl beim Import setzt die Gruppe | `students`, `teachers` oder `team` |
| `variants` | ja | Liste mit 1 bis 20 Varianten |
| je Variante | ja | `title` und `questions` wie bei der Einzelvariante (Abschnitt 2). `intro` ist optional. Die Gruppe steht auf Paketebene, nicht je Variante |

Alle Varianten des Pakets bekommen die Gruppe des Pakets. Die Auswahl beim Import überschreibt sie für das ganze Paket.

---

## 4. Fragetypen

| Typ (`type`) | Anzeige für die Antwortenden | Zusatzangaben | Antwort wird gespeichert als |
|---|---|---|---|
| `short` | Einzeiliges Feld, höchstens 150 Zeichen | keine | Text |
| `long` | Mehrzeiliges Feld, höchstens 2.000 Zeichen | keine | Text |
| `number` | Zahlenfeld, nur ganze Zahlen | keine | Ganze Zahl |
| `scale` | Schieberegler mit `steps` Stufen und den `labels` darunter | `steps`, `labels` | Zahl von 1 bis `steps` |
| `emoji` | Fünf Emojis, eines wählen | `preselect` | Zahl von 1 bis 5 |
| `single` | Eine Antwort aus `options` | `options`, `display` | Text der gewählten Antwort |
| `multi` | Mehrere Antworten aus `options` | `options`, `display` | Liste der gewählten Antworten |

Ältere Typen, die nur aus den Standardformularen stammen und lesbar bleiben:

| Typ | Bedeutung | Hinweis |
|---|---|---|
| `yesno` | Ja oder Nein | Keine Zusatzangaben nötig. Gespeichert als `yes` oder `no` |
| `name` | Freiwilliges Namensfeld | Wird nicht zu den Antworten gezählt |
| `text` | Freitext | Wird wie `long` behandelt |
| `choice` | Auswahl | Wird wie `single` behandelt |

Neue Dateien verwenden die Typen der Tabelle oben. Die älteren Typen sind nur für die Standardformulare gedacht.

---

## 5. Beispiele

### 5.1 Skala mit Beschriftungen

```json
{ "id": "s1", "type": "scale", "text": "Wie zufrieden waren Sie?", "required": true, "steps": 4, "labels": ["unzufrieden", "eher unzufrieden", "eher zufrieden", "zufrieden"] }
```

Ohne Beschriftungen: `"labels": []` oder das Feld weglassen. Dann stehen nur die Zahlen da.

### 5.2 Emoji mit Vorauswahl

```json
{ "id": "e1", "type": "emoji", "text": "Wie war die Stimmung in der Klasse?", "required": false, "preselect": true }
```

Die Emojis sind fest: 😞 🙁 😐 🙂 😀. Mit `preselect: true` ist das mittlere 😐 schon gewählt.

### 5.3 Auswahl als Dropdown mit Suche

```json
{ "id": "a1", "type": "single", "text": "Welche Schule besuchen Sie?", "options": ["Gymnasium", "Gesamtschule", "Oberschule", "Berufsschule"], "display": "dropdown", "group": "Angaben" }
```

### 5.4 Mehrfachauswahl als Liste

```json
{ "id": "m1", "type": "multi", "text": "Was hat Ihnen gefallen?", "options": ["Die Gruppe", "Die Themen", "Die Methoden"], "display": "list", "group": "Rückblick" }
```

---

## 6. Fehlermeldungen beim Import

Der Import prüft die gesamte Datei, bevor er etwas speichert. Ist etwas ungültig, wird nichts angelegt. Die Meldung nennt die Stelle. Bei Gruppenpaketen steht vorn die Variante, bei Fragen die Frage in der Datei (gezählt ab 1).

| Meldung | Ursache | Abhilfe |
|---|---|---|
| Die Datei ist kein gültiges JSON. | Die Datei enthält kein JSON, z. B. ein Komma zu viel oder fehlende Anführungszeichen | Datei in einem JSON-Prüfer kontrollieren |
| Die Datei ist keine Fragebogen-Datei aus dem Portal (erwartet: vdbs-feedback-form). | Falsche oder fehlende Kennung `format` | Kennung exakt schreiben |
| Die Datei ist kein Gruppenpaket aus dem Portal (erwartet: vdbs-feedback-bundle). | Paket erwartet, aber Einzelvariante oder andere Kennung | Richtige Kennung oder richtige Datei |
| Bitte wählen Sie eine Gruppe (SuS, LuL oder Teamende) … | Keine gültige Gruppe in der Datei und keine Auswahl beim Import | Gruppe in die Datei schreiben oder auf der Importseite wählen |
| Die Datei hat keinen Titel. | `title` fehlt oder ist leer | Titel ergänzen |
| Die Datei enthält keine Fragen. | `questions` ist leer oder fehlt | Mindestens eine Frage ergänzen |
| Ein Formular darf höchstens 40 Fragen haben. | Zu viele Fragen | Fragen auf zwei Varianten verteilen |
| Das Gruppenpaket enthält keine Varianten. | `variants` ist leer | Mindestens eine Variante ergänzen |
| Ein Gruppenpaket darf höchstens 20 Varianten enthalten. | Zu viele Varianten | Paket teilen |
| Frage N: Der Fragetyp „…“ ist unbekannt. | Typ nicht in der Tabelle oder falsch geschrieben | Typ aus Abschnitt 4 verwenden |
| Frage N: Die Kennung „…“ fehlt, ist ungültig oder doppelt. | `id` fehlt, enthält unzulässige Zeichen oder kommt zweimal vor | Eindeutige Kennung aus Buchstaben, Ziffern, `_` und `-` |
| Frage N: Eine Frage braucht einen Text. | `text` fehlt oder ist leer | Fragetext ergänzen |
| Frage N: Eine Auswahlfrage braucht zwischen 2 und 12 Antworten, eine pro Zeile. | Zu wenige oder zu viele Antworten, oder leere Einträge bleiben übrig | Antworten ergänzen oder kürzen |
| Frage N: Eine Skala hat 4, 5 oder 6 Stufen. | `steps` hat einen anderen Wert | 4, 5 oder 6 setzen |
| Frage N: Eine Skala mit N Stufen braucht N Beschriftungen, eine pro Zeile, oder gar keine. | `labels` hat eine andere Anzahl als `steps` | Genau so viele Beschriftungen wie Stufen oder die Liste leer lassen |
| Variante N: … | Die Fehlermeldung betrifft die N-te Variante eines Pakets | Die genannte Variante korrigieren |

---

## 7. Eine Datei von Hand schreiben: Schritt für Schritt

1. Das Beispiel `beispiel-variante.json` herunterladen und als Vorlage öffnen.
2. `format`, `audience`, `title` und `intro` anpassen.
3. Für jede Frage einen Eintrag im Abschnitt `questions` schreiben. Jeder Eintrag braucht `id`, `type` und `text`.
4. Bei Auswahl `options` mit 2 bis 12 Antworten füllen. Bei Skala `steps` setzen.
5. Die Datei in einem JSON-Prüfer kontrollieren, z. B. dem Online-Prüfer deines Editors.
6. Auf der Importseite hochladen. Bei Fehlern die Meldung lesen und die genannte Frage korrigieren.

Tipp: Am schnellsten gelingt eine neue Datei, wenn man eine bestehende Variante exportiert, die Kopie in einem Texteditor ändert und wieder importiert.

---

## 8. Export

- **Eine Variante:** Auf der Fragen-Übersicht eines Formulars „Als Datei exportieren“, oder über „Mehr“ in der Formularübersicht. Ergebnis: Datei `fragebogen-<gruppe>-<titel>.json` mit der Kennung `vdbs-feedback-form`.
- **Eine ganze Gruppe:** Auf der Formularübersicht bei der Gruppe „Alle Varianten exportieren“. Ergebnis: Datei `feedback-gruppe-<gruppe>.json` mit der Kennung `vdbs-feedback-bundle`.

Exportiert werden nur Formularinhalte. Antworten, Links und Personendaten sind nicht enthalten. Die Datei ist daher unbedenklich weiterzugeben, sie enthält aber die Fragen und deren Texte.

---

## 9. Verhalten beim Import im Überblick

| Frage | Antwort |
|---|---|
| Wird ein bestehendes Formular überschrieben? | Nein. Der Import legt immer eine neue Variante an. |
| Werden Gruppen aus der Datei übernommen? | Ja, wenn die Datei eine gültige Gruppe nennt. Die Auswahl auf der Importseite hat Vorrang. |
| Was passiert bei Fehlern in einem Paket? | Keine Variante wird angelegt. |
| Werden die Fragen-IDs geändert? | Nein. Die IDs aus der Datei bleiben erhalten. |
| Wird die Datei gespeichert? | Nein. Nur die daraus erzeugte Variante wird gespeichert. |
| Gibt es eine Vorschau vor dem Speichern? | Nein. Man prüft die neue Variante nach dem Import über „Vorschau“. |

---

## 10. Technische Hinweise

- Prüfung und Anlage: `FeedbackForms::importVariant()` und `FeedbackForms::importBundle()`. Die Fragen laufen durch `applyQuestion()`, dieselbe Logik wie beim Bearbeiten.
- Export: `FeedbackTransfer::export()` und `FeedbackTransfer::exportBundle()`.
- Routen: `feedback-forms.import`, `feedback-forms.import.store`, `feedback-forms.export`, `feedback-forms.group.export`, `feedback-forms.example`.
- Beispieldateien: `resources/feedback-beispiele/`. Der Download liefert nur diese zwei Dateien aus.
