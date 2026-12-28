# 73 Feedback: Handbuch für Formulare, Varianten, Import und Export

Stand: 2026-12-28. Dieses Handbuch beschreibt das Feedback-Modul (`app/Modules/Feedback`) so, wie es jetzt im Portal arbeitet. Es richtet sich an die Koordination und die Geschäftsstelle, die die Formulare pflegen, und an alle, die Seminare mit Rückmeldungen planen. Technische Hinweise stehen am Ende je Abschnitt.

---

## 1. Überblick

Nach einem Seminar bitten wir drei Gruppen um eine Rückmeldung:

| Gruppe | Kürzel | Wer antwortet | Wie der Link zu ihr kommt |
|---|---|---|---|
| Schüler:innen | SuS | Schülerinnen und Schüler der Klasse | Aushang oder Link im Unterricht |
| Lehrkräfte | LuL | Lehrkräfte der Klasse | Link per E-Mail oder im Seminarfenster |
| Teamende | Teamende | Teamende des Seminars | Link über das Teamportal |

Für jede Gruppe gibt es **Formulare**. Ein Formular besteht aus einem Titel, einer Einleitung und mehreren **Fragen**. Jede Gruppe kann mehrere **Varianten** haben. Je Seminar wählt man für jede Gruppe, welche Variante gilt. Aus einer Auswahl entsteht dann ein **Link**, den man im Unterricht teilt oder als Aushang druckt.

Die Antworten sind anonym. Auswertungen erscheinen erst, wenn ein Link genug Antworten hat (Standard: 5). Das schützt davor, dass man aus einer Auswertung auf eine Einzelperson schließen kann.

---

## 2. Begriffe

- **Gruppe (Zielgruppe, „Audience“):** SuS, LuL oder Teamende. Die drei Gruppen stehen fest und lassen sich nicht ergänzen.
- **Formular:** Ein Fragebogen einer Gruppe. Jedes Formular hat einen Titel, eine Einleitung, Fragen und eine Fassung.
- **Variante:** Ein weiteres Formular derselben Gruppe. Varianten sind gleichberechtigt; man wählt sie je Seminar aus.
- **Standardformular:** Das erste Formular einer Gruppe, das bei Auslieferung angelegt wird. Es ist ein Formular wie jedes andere; es lässt sich auf den Stand der Auslieferung zurücksetzen.
- **Frage:** Ein Eintrag mit Fragetext, Hinweis, Fragetyp, Pflichtkennzeichen, Gruppe und den Angaben des Typs.
- **Fragen-Gruppe (Seite):** Aufeinanderfolgende Fragen mit demselben Gruppennamen erscheinen gemeinsam auf einer Seite des Formulars. Nicht zu verwechseln mit den drei Zielgruppen.
- **Fassung:** Jede Speicherung erzeugt eine neue Fassung (Nummer hochzählen). Links merken sich die Fassung, mit der sie angelegt wurden. Änderungen wirken nur auf Links, die danach angelegt werden.
- **Link:** Eine Einladung zu einem Formular für ein Seminar. Er hat einen Zeitraum, eine Höchstzahl an Antworten und eine Bezeichnung (z. B. „Klasse 8b“).
- **Auswertung:** Zusammenfassung der Antworten eines Links oder mehrerer Links.

---

## 3. Berechtigungen

| Aufgabe | Berechtigung | Rollen (Standard) |
|---|---|---|
| Formulare, Fragen, Varianten, Import, Export, Aushang, Links anlegen, Anonymisieren | `feedback.manage` | nur die Rolle Koordination |
| Auswertung ansehen | `feedback.view` | nur die Rolle Koordination |

Hinweis: Geschäftsstelle und Vorstand haben heute keine Feedback-Berechtigung. Wenn sie Formulare pflegen sollen, muss die Berechtigung `feedback.manage` bei diesen Rollen ergänzt werden (Support\Capabilities).

Die öffentliche Antwortseite braucht kein Konto. Sie ist über den Link (Token) erreichbar und mit Drosselung und Bot-Schutz abgesichert.

---

## 4. Formulare und Varianten

### 4.1 Übersicht (`/koordination/feedback`)

Die Seite listet die drei Gruppen untereinander. Unter jeder Gruppe steht eine Tabelle mit den Varianten:

- **Variante:** Titel des Formulars.
- **Fragen:** Anzahl der Fragen.
- **Fassung:** Nummer der aktuellen Fassung.
- **Status:** „aktiv“ oder „aus“. Nur aktive Varianten erscheinen bei der Auswahl je Seminar.
- **Aktionen:** Fragen (Übersicht und Bearbeitung), Vorschau (so sehen es die Antwortenden), Exportieren (JSON), Einschalten oder Ausschalten.

Darunter steht das Feld **„Neue Variante für …“**. Es legt eine Kopie der Fragen und der Einleitung der ersten Variante dieser Gruppe an. Den Namen wählt man selbst, z. B. „Kurzfassung“. Danach ändert man die Kopie frei.

Oben rechts führt der Button **„Variante importieren“** zur Importseite (Abschnitt 8).

### 4.2 Variante anlegen

1. Auf der Übersicht bei der gewünschten Gruppe den Namen der neuen Variante eingeben.
2. „Variante anlegen“ wählen.
3. Die neue Variante öffnet sich auf der Fragen-Übersicht. Sie ist sofort aktiv.

Die Kopie ist eigenständig. Änderungen an der Kopie wirken nicht auf das Ausgangsformular.

### 4.3 Variante ein- und ausschalten

Mit „Ausschalten“ verschwindet eine Variante aus der Auswahl je Seminar. Bestehende Links bleiben unverändert und laufen weiter. Eine Gruppe braucht immer mindestens ein aktives Formular. Wer das letzte aktive ausschalten will, bekommt die Meldung „Mindestens ein Formular dieser Gruppe muss aktiv bleiben.“

### 4.4 Auswahl je Seminar

Auf der Seminarseite steht im Bereich Feedback das Formular „Feedbacklinks anlegen“. Dort wählt man:

- **Für wen?** Eine oder mehrere Gruppen (SuS, LuL, Teamende).
- **Bogen für die Gruppe:** Erscheint nur, wenn es für diese Gruppe mehr als eine aktive Variante gibt. Ohne Auswahl gilt die erste aktive Variante (die mit der kleinsten Nummer).
- **Offen ab, offen bis:** Standard ist der erste Termin bis 14 Tage nach dem letzten Termin.
- **Höchstens so viele Antworten:** Leer lassen. Bei Klassen gilt dann das Anderthalbfache der erwarteten Teilnehmenden.
- **Bezeichnung:** z. B. „Klasse 8b“. Hilft beim Unterscheiden mehrerer Links.

Mehrere Links je Seminar sind möglich, z. B. ein Link je Klasse oder je Gruppe mit einer anderen Variante.

### 4.5 Export und Import einer Variante

Siehe Abschnitt 8.

---

## 5. Fragen bearbeiten

### 5.1 Fragen-Übersicht (`/koordination/feedback/{formular}/fragen`)

Die Übersicht zeigt oben den **Kopf** (Titel und Einleitung, speicherbar), darunter die Tabelle der Fragen mit Platz, Gruppe, Frage, Typ, Pflicht und Angaben. Darunter stehen **„Neue Frage“**, **„Auf Standard zurücksetzen“** und die Vorschau.

Beim Zurücksetzen verliert die Variante ihre Änderungen. Das geht nur bei den Standardformularen. Varianten lassen sich nicht zurücksetzen; man löscht sie nicht, sondern schaltet sie aus.

### 5.2 Eine Frage bearbeiten (`…/fragen/{frage}`)

Die Seite zeigt nur die Einstellungen, die zum gewählten Fragetyp gehören:

| Angabe | Wann sichtbar | Bedeutung |
|---|---|---|
| Fragetyp | immer | Wie die Frage beantwortet wird (Abschnitt 6) |
| Fragetext | immer | Der Text, den die Antwortenden lesen (höchstens 300 Zeichen) |
| Hinweis | immer | Kleiner Zusatz unter der Frage (höchstens 300 Zeichen) |
| Gruppe | immer | Name der Seite, auf der die Frage erscheint (Abschnitt 7) |
| Platz | immer | Reihenfolge im Formular |
| Pflichtfrage | außer bei Namensfeld | Die Frage muss beantwortet werden |
| Antworten | Einfach- und Mehrfachauswahl | Eine Zeile je Antwort, zwei bis zwölf Antworten |
| Darstellung | Einfach- und Mehrfachauswahl | Liste (untereinander) oder Dropdown mit Suche |
| Stufen | Skala | 4, 5 oder 6 |
| Beschriftungen | Skala | Keine oder genau eine Zeile je Stufe |
| Vorauswahl | Emojiauswahl | Ob das mittlere Emoji schon gewählt ist |
| Entfernen | immer | Die Frage fällt aus dem Formular |

Mit „Als neue Fassung speichern“ wird die Änderung übernommen. Die übrigen Fragen bleiben unverändert, auch ihre Pflicht-Markierung.

Ältere Fragetypen (Ja/Nein, Namensfeld) bleiben lesbar. Man kann sie auf einen der angebotenen Typen umstellen.

### 5.3 Antworten zu einer Frage hinzufügen und entfernen

Bei Einfach- und Mehrfachauswahl steht jede Antwort in einer eigenen Zeile mit „Entfernen“. Mit „Antwort hinzufügen“ kommt eine neue Zeile dazu. Leere Zeilen werden beim Speichern ignoriert. Bleiben weniger als zwei Antworten übrig, wird nichts gespeichert, und die Meldung nennt den Grund.

---

## 6. Fragetypen

| Typ | Was die Antwortenden sehen | Gespeichert als |
|---|---|---|
| Kurzantwort (eine Zeile) | Ein einzeiliges Feld, höchstens 150 Zeichen | Text |
| Langantwort (Textfeld) | Ein mehrzeiliges Feld, höchstens 2.000 Zeichen | Text |
| Zahl | Ein Zahlenfeld, nur ganze Zahlen | Ganze Zahl |
| Skala (Schieberegler) | Ein Schieberegler mit 4, 5 oder 6 Stufen und den Beschriftungen darunter. Ohne Bewegung bleibt die Frage leer | Zahl von 1 bis zur Stufenzahl |
| Emojiauswahl | Fünf Emojis (von traurig bis fröhlich), eines wählen; mit Vorauswahl ist das mittlere schon gewählt | Zahl von 1 bis 5 |
| Einfachauswahl | Eine Antwort aus einer Liste; als Liste untereinander oder als Dropdown mit Suche | Text der gewählten Antwort |
| Mehrfachauswahl | Mehrere Antworten; als Liste untereinander oder als Dropdown mit Suche und Auswahl-Chips | Liste der gewählten Antworten |

Ältere Typen (nur lesbar): **Ja oder Nein** (gespeichert als „yes“ oder „no“) und **Name (freiwillig)** (wird nicht zu den Antworten gezählt).

Hinweise:

- Der Schieberegler hat keine Antwort, bis man ihn bewegt. Die Anzeige sagt „Noch keine Angabe“. Ohne JavaScript kann man die Skala nicht beantworten.
- Eine Zahlenfrage nimmt nur ganze Zahlen an. Mindest- und Höchstwerte gibt es nicht.

---

## 7. Gruppen von Fragen (Seiten)

Jede Frage kann einer **Fragen-Gruppe** zugeordnet werden. Aufeinanderfolgende Fragen mit demselben Namen erscheinen auf einer Seite. Das Formular führt mit „Weiter“ und „Zurück“ durch die Seiten, und jede Seite hat einen Titel.

- Ungruppierte Fragen bilden zusammen eine Seite.
- Gleiche Namen müssen nebeneinander stehen. Liegt eine andere Frage dazwischen, entstehen zwei Seiten mit demselben Namen.
- Die Vorschläge im Feld „Gruppe“ kommen aus den vorhandenen Namen des Formulars. Ein Name wird nicht zentral umbenannt; man ändert ihn bei jeder Frage.
- Ohne JavaScript stehen alle Seiten untereinander, und das Formular wird in einem Zug abgeschickt.

---

## 8. Import und Export von Varianten

### 8.1 Zweck

Eine Variante lässt sich als Datei herunterladen und in einem anderen Portal oder später wieder einspielen. Wer eine Variante als Vorlage braucht, exportiert eine bestehende und importiert sie als neue Variante. Das ist schneller als jede Frage neu anzulegen.

### 8.2 Export

- Auf der Übersicht bei einer Variante „Exportieren“ wählen. Der Browser lädt eine JSON-Datei herunter, z. B. `fragebogen-students-kurzfassung.json`.
- Die Datei enthält Gruppe, Titel, Einleitung, Fragen mit allen Angaben und den Zeitpunkt des Exports.
- Die Datei enthält keine Antworten und keine Personendaten.

### 8.3 Dateiformat

Die Datei ist UTF-8, JSON, und hat das Format `vdbs-feedback-form` in Version 1:

```json
{
    "format": "vdbs-feedback-form",
    "version": 1,
    "exportiert_am": "2026-12-28T10:00:00+01:00",
    "audience": "students",
    "title": "Kurzfassung Rückmeldung",
    "intro": "Danke, dass du mitmachst. Du gibst keinen Namen an.",
    "questions": [
        {
            "id": "k1",
            "type": "scale",
            "text": "Wie hat dir das Seminar gefallen?",
            "required": true,
            "steps": 5,
            "labels": ["gar nicht", "eher nicht", "teils, teils", "eher gut", "sehr gut"],
            "group": "Gesamteindruck"
        },
        {
            "id": "k2",
            "type": "single",
            "text": "Was hat dir am meisten gefallen?",
            "required": false,
            "options": ["Die Gruppe", "Die Themen", "Die Methoden"],
            "display": "list",
            "group": "Gesamteindruck"
        },
        {
            "id": "k3",
            "type": "long",
            "text": "Was sollen wir ändern?",
            "required": false,
            "group": "Verbesserungen"
        }
    ]
}
```

Felder:

| Feld | Pflicht | Regel |
|---|---|---|
| `format` | ja | Muss `vdbs-feedback-form` sein |
| `version` | nein | Derzeit 1 |
| `audience` | ja | `students`, `teachers` oder `team` |
| `title` | ja | Nicht leer, höchstens 200 Zeichen |
| `intro` | nein | Höchstens 1.000 Zeichen |
| `questions` | ja | Mindestens eine, höchstens 40 Fragen |
| Frage `id` | ja | 1 bis 20 Zeichen aus Buchstaben, Ziffern, `_` und `-`; in der Datei eindeutig |
| Frage `type` | ja | Einer der Typen aus Abschnitt 6, oder ein älterer Typ (`yesno`, `name`) |
| Frage `text` | ja | Nicht leer, höchstens 300 Zeichen |
| `hint`, `group`, `display`, `steps`, `labels`, `options`, `preselect`, `required` | nein | Wie in Abschnitt 5.2 beschrieben |

Die Angaben `labels` und `options` sind Listen von Texten. `steps` ist 4, 5 oder 6.

### 8.4 Import

1. Auf der Übersicht „Variante importieren“ wählen.
2. Die JSON-Datei auswählen (höchstens 512 KB).
3. „Importieren“ wählen.

Ergebnis:

- **Erfolg:** Die Variante liegt in der Gruppe aus der Datei, ist aktiv und öffnet sich auf der Fragen-Übersicht. Die Gruppe lässt sich danach nicht mehr ändern.
- **Fehler:** Es wird nichts gespeichert. Die Meldung nennt die Frage, zum Beispiel „Frage 2: Eine Auswahlfrage braucht zwischen 2 und 12 Antworten, eine pro Zeile.“

Typische Fehlermeldungen:

| Meldung | Ursache | Abhilfe |
|---|---|---|
| Die Datei ist keine Fragebogen-Datei aus dem Portal | Fehlendes oder falsches Feld `format` | Datei neu exportieren |
| Die Gruppe in der Datei ist unbekannt | `audience` ist nicht `students`, `teachers` oder `team` | Im Editor prüfen und korrigieren |
| Die Datei hat keinen Titel | `title` fehlt oder ist leer | Ergänzen |
| Die Datei enthält keine Fragen | `questions` ist leer | Ergänzen |
| Frage N: Der Fragetyp „…“ ist unbekannt | Typ nicht in der Liste | Typ aus Abschnitt 6 verwenden |
| Frage N: Die Kennung „…“ fehlt, ist ungültig oder doppelt | `id` fehlt, enthält Ungültiges oder kommt zweimal vor | Eindeutige Kennung vergeben |
| Frage N: Eine Auswahlfrage braucht zwischen 2 und 12 Antworten | Zu wenige oder zu viele Antworten | Antworten ergänzen oder kürzen |
| Frage N: Eine Skala hat 4, 5 oder 6 Stufen | Andere Stufenzahl | 4, 5 oder 6 wählen |
| Frage N: Eine Skala mit … Stufen braucht … Beschriftungen | Falsche Zahl an Beschriftungen | Genau so viele Zeilen wie Stufen oder keine |

### 8.5 Grenzen

- Die Datei lässt sich nur im JSON-Format einlesen. Excel-Tabellen gehen nicht.
- Bildfragen oder Dateianhänge gibt es nicht.
- Ein Import überschreibt keine Variante. Er legt immer eine neue an.

---

## 9. Vorschau

„Vorschau“ zeigt das Formular so, wie es die Antwortenden sehen, ohne dass etwas abgeschickt werden kann. Die Vorschau ist der beste Test vor dem Anlegen von Links.

---

## 10. Links, Aushang und Antworten

### 10.1 Zustände eines Links

| Zustand | Bedeutung | Antworten möglich |
|---|---|---|
| noch nicht offen | Der Zeitraum beginnt später | nein |
| offen | Der Zeitraum läuft, Antworten sind erlaubt | ja |
| beendet | Die Koordination hat den Link beendet | nein |
| abgelaufen | Die Frist ist vorbei | nein |
| voll | Die Höchstzahl an Antworten ist erreicht | nein |

### 10.2 Aushang

Auf der Seminarseite bei einem Link „Aushang drucken“. Der Aushang zeigt einen QR-Code und die Adresse des Links, den Zeitraum und das Seminar. Er druckt auf A4 in Schwarz-Weiß.

### 10.3 Beenden

Ein Link lässt sich auf der Seminarseite beenden. Danach nimmt er keine Antworten mehr an.

### 10.4 Auswertung

- **Je Seminar:** Auf der Seminarseite „Auswertung ansehen“ oder über die Feedback-Auswertung. Pro Link erscheinen die Ergebnisse, sobald genug Antworten da sind (Standard: 5).
- **Über mehrere Seminare:** Die Feedback-Auswertung mit Filtern (Jahr, Leistung, Schule, Gruppe) und CSV-Export.
- Auswertungen zeigen Anzahl, Durchschnitt bei Skalen und Zahlen, Verteilungen sowie bei Langantworten eine zufällig sortierte Liste der Texte.

### 10.5 Anonymisieren

Auf der Auswertungsseite eines Seminars lassen sich Links anonymisieren. Dabei verschwinden die Einzelantworten; es bleiben Zahlen im Archiv. Das ist unumkehrbar.

### 10.6 Erinnerungen und Aufbewahrung

- Lehrkräfte und Teamende bekommen eine Erinnerung, wenn sieben Tage nach dem letzten Termin noch zu wenig geantwortet wurde (`FEEDBACK_REMIND_AFTER_DAYS`).
- Einzelantworten werden zwölf Monate nach Ende des Links aufbewahrt und danach gelöscht oder anonymisiert (`FEEDBACK_RETENTION_MONTHS`).
- Die Schwelle für Auswertungen liegt bei fünf Antworten je Link (`FEEDBACK_MIN_RESPONSES`).

---

## 11. Technische Hinweise für die Entwicklung

- Formulare: `FeedbackForm`, Fassungen: `FeedbackFormVersion`, Services: `FeedbackForms` (Speichern, Varianten, Import), `FeedbackTransfer` (Export), `FeedbackLinks`, `FeedbackSubmissions`, `FeedbackEvaluation`.
- Standardfragen: `FeedbackDefaults` (Typen `OFFERED`, `TYPES`, `DISPLAYS`, `SCALE_STEPS`, `EMOJIS`).
- Migrationen: `2026_12_07_000001_create_feedback_tables`, `2026_12_30_000004_convert_feedback_question_types` (Freitext wird Langantwort, Auswahl wird Einfachauswahl, Skalen bekommen fünf Stufen).
- Routen: `app/Modules/Feedback/Http/routes.php`, Namen `feedback-forms.*` (Übersicht, Import, Variante, Aktiv, Export, Fragen).
- Views: `resources/views/feedback/` (Formulare, Fragen, Import, Vorschau, Antwortseite, Auswertung, Aushang), Seminarbereich in `resources/views/seminars/_feedback.blade.php`.
- Schieberegler: `resources/js/feedback-controls.js` und `resources/css/vdbs/components/forms/slider.css`.
- Die Frage-Speicherung läuft über `FeedbackForms::save()` und `saveQuestion()`. Fragen, die im Eingang fehlen, bleiben unverändert.

## 12. Nachtrag: Gruppenpaket und Gruppenwahl beim Import

- **Gruppenpaket exportieren:** Auf der Übersicht bei der Gruppe „Alle Varianten exportieren“. Die Datei (Format `vdbs-feedback-bundle`) enthält alle Varianten der Gruppe; jede Variante hat dasselbe Inhaltsformat wie die Einzeldatei.
- **Gruppenpaket importieren:** Dieselbe Importseite erkennt das Paket. Es legt alle Varianten auf einmal an. Ist eine davon ungültig, wird nichts gespeichert; die Meldung nennt die Variante und die Frage.
- **Gruppe beim Import wählen:** Das Feld „Gruppe“ auf der Importseite überschreibt die Gruppe aus der Datei. Eine Datei ohne Gruppe braucht diese Auswahl.
- **Eine Variante exportieren:** Auf der Fragen-Übersicht des Formulars und über „Mehr“ in der Formularübersicht.

- **Dateiformat im Detail:** `75_FEEDBACK_DATEIFORMAT.md` (alle Felder, Regeln, Fehlermeldungen und eine Schritt-für-Schritt-Anleitung). Beispieldateien stehen auf der Importseite zum Download.
