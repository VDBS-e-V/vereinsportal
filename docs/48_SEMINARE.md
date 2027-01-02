# 48 Seminare (Schulseminare und Honorar)

Bereich **Koordination**, Seiten **Seminare** (`/koordination/seminare`) und Honorar am Seminar. Umgesetzt sind die Stufen 1 und 2
aus `docs/47_SEMINARPLANUNG.md` für vier Produkte: **SV-Tage**, **SV-Coaching**, **SV-Wahl** und **Begleitung GSV-Sitzungen**. SV-Fahrt, das Anmeldesystem
für Großveranstaltungen folgen später.

## Rechte

| Berechtigung | Rollen | Wirkung |
|---|---|---|
| `seminars.view` | Koordination, Geschäftsstelle, Vorstand | Seminare ansehen |
| `seminars.manage` | Koordination, Geschäftsstelle, Vorstand | anlegen, ändern, löschen, Status, Termine, Notizen, Honorar |

## Seminar

Felder: Titel, Leistung, Schule (Pflicht, Auswahl nur aus Partnerschulen, siehe unten), Klassenstufe, erwartete Teilnehmende, Notiz. Auf der Seite einer Schule führt
„Seminar anlegen“ mit vorgewählter Schule hierher. Eine Schule mit Seminaren lässt sich nicht löschen (Status stattdessen).

**Kostenstelle und Klassen/Gruppen:** Am Seminar gibt es keine Kostenstelle und keine Anzahl Klassen oder Gruppen mehr (Spalten `seminars.cost_center` und `seminars.classes_count` entfernt, Migration `2027_01_05_000001`). Anträge behalten ihre eigene Kostenstelle, die beim Antrag gewählt wird; sie wird nicht mehr aus dem Seminar übernommen.

**Räume:** Tabelle `seminar_rooms`. Räume liegen außerhalb von Schulen und haben keinen Schulbezug. Felder: Name des Ortes, Anschrift (Straße, PLZ, Ort), Kontakt (Ansprechperson, Telefon, E-Mail), Webseite (ohne Protokoll wird https:// ergänzt), Beschreibung, Eigenschaften und Ausstattung (je Zeile eine Angabe), Plätze, aktiv. Ein Termin verweist optional über `seminar_sessions.room_id` auf einen Raum; das Formular sucht den Raum per Suchfeld (`/koordination/raeume/suche`, nur aktive Räume). Ohne Raum bleibt die freie Ortsangabe. Ein Raum mit Terminen wird nur deaktiviert, sonst gelöscht. Pflege unter `/koordination/raeume` (Menüpunkt „Räume“ auf der Seminarseite).

**Termine:** Die Seite eines Seminars hat den Knopf „Termin hinzufügen“, der ein Dialogfenster öffnet. Alle kommenden oder vergangenen Termine stehen gesammelt unter „Termine“ (`/koordination/seminare/termine`, Suche und Zeitraum).

**Bereiche:** Die Übersicht ist eine eigene Seite (`/koordination/seminare/uebersicht`) mit Unterseiten Seminare, Termine und Räume.

**Seite eines Seminars** (`/koordination/seminare/{id}`) mit Tabs: Übersicht (Angaben, Honorar, Notiz), Termine, Team, Unterlagen (Dokumente, Verträge, Schreiben), Auswertung (Formular-Summen, Feedbacklinks) und Verlauf. Die Unterseiten sind `/{id}/termine`, `/{id}/team`, `/{id}/unterlagen`, `/{id}/auswertung` und `/{id}/verlauf`. Unterlagen und Auswertung erscheinen nur mit der jeweiligen Berechtigung; eine direkte Adresse ohne Berechtigung liefert 403. Aktionen kehren auf die Seite zurück, auf der sie ausgelöst wurden (z. B. Termin → Termine, Notiz → Verlauf, Dokument → Unterlagen).

**Status:** Anfrage → In Planung → Terminiert → Bestätigt → Durchgeführt → Abgeschlossen, jederzeit Abgesagt (danach wieder Anfrage). Regeln:
„Terminiert“ und „Bestätigt“ brauchen mindestens einen Termin, „Bestätigt“ zusätzlich das Honorar. Löschen nur bei Anfrage oder Abgesagt.

**Termine** (Einheiten): Datum, Beginn, Ende, Ort (Vorschlag: die Schule), Hinweis. **Verlauf:** jede Änderung (Anlegen, Änderung mit Feldnamen, Status,
Termine, Honorar, Notiz) steht mit Person und Zeit am Seminar (Tabelle `seminar_events`). Das allgemeine Protokoll bekommt nur die
Ereignisse `seminar.created/updated/deleted/status_changed`, ohne Inhalte.

## Honorar (ohne Angebote)

Angebote, Kostenvoranschläge, Preislisten und Textbausteine sind **entfernt** (Entscheidung „Angebote entfallen ganz“). Der Kostenrechner, die Seiten „Kostenvoranschläge“, „Preise“ und „Texte“ und die Tabellen `seminar_quotes`, `seminar_quote_versions`, `seminar_price_lists` und `seminar_product_texts` gibt es nicht mehr (Migration `2026_12_30_000001`).

Das Honorar trägt die Koordination direkt am Seminar ein (Formular „Honorar“, Euro):

- **Honorar je Person** (`seminars.honorarium_cents`), wird in den Vertrag jeder bestätigten Person übernommen.
- **Zuschlag Seminarleitung** je Person (`seminars.leader_rate_cents`), optional. Er kommt zur Vergütung der Person hinzu, die Seminarleitung ist (`Contracts::honorarium`, `Contracts::leaderRate`).
- Ohne Honorar lässt sich das Seminar nicht ausschreiben (Prüfliste „Honorar je Person eingetragen“) und nicht auf „Bestätigt“ setzen.
- Die Schule bestätigt nur noch den Termin.
- Die Statistik und die Mappe weisen „Honorar gesamt“ aus: Honorar je Person mal bestätigte Teamende.

Die Dokumentart „Kostenvoranschlag“ bleibt für bereits abgelegte Dateien erhalten und ist geschützt (`SeminarDocument::PROTECTED_KINDS`).


## Teamende bekunden Interesse und die Koordination stellt das Team zusammen (Stufe 3)

Bereich **Teamende**, Seiten **Seminare** (`/teamende/seminare`) und **Profil** (`/teamende/profil`, Berechtigung `seminars.apply` für die Rolle Teamende). Umsetzung von Abschnitt 7 aus `docs/47_SEMINARPLANUNG.md` nach folgendem Ablauf:

1. **Freigabe:** Die Koordination trägt am Seminar (Abschnitt „Team“) **Bedarf**, **Stichtag** und die **gesuchten Kompetenzen** ein. Der Stichtag ist Pflicht, sobald es einen Bedarf gibt. Das Seminar muss „Terminiert“ sein.
2. **Interesse bekunden:** Teamende sehen Seminare mit offenem Stichtag (Titel, Leistung, Stadt, Termine, Stichtag, gesuchte Kompetenzen, Honorar-Überblick je Person) und bekunden **Interesse** (optional mit Nachricht und dem Hinweis, dass sie auch die Seminarleitung übernehmen würden). Bis zum Stichtag (einschließlich) lässt sich das Interesse zurückziehen und erneut bekunden. Danach geht nichts mehr, und das Seminar verschwindet aus der Liste der offenen Seminare.
3. **Stichtag vorbei:** Die Koordination bekommt **einmal je Stichtag** eine E-Mail (`php artisan seminars:team-deadlines`, täglich geplant; ohne Namen). Ein neuer Stichtag löst die Meldung erneut aus. Vor dem Stichtag lässt sich nicht entscheiden; wer früher sichten will, setzt den Stichtag auf heute oder früher.
4. **Sichten und Team zusammenstellen:** Die Tabelle „Interessenbekundungen“ zeigt je Person **Alter** (aus dem Geburtsdatum der Stammdaten), **Geschlecht** (freiwillige Selbstangabe), **Kompetenzen** (gesuchte hervorgehoben), **Erfahrung** (Zahl der durchgeführten Seminare, in denen die Person schon im Team war, Erfahrung in der Seminarleitung, Freitext), Nachricht, **Überschneidungen** mit ihren bestätigten Seminaren, eine **interne Notiz** und die Aktionen „Ins Team“ bzw. „Nicht berücksichtigen“. Darunter fasst „Zusammensetzung des Teams“ zusammen: Größe, Geschlechter, Durchschnittsalter, Zahl mit Interesse oder Erfahrung in der Seminarleitung und welche gesuchten Kompetenzen abgedeckt sind oder fehlen. Alter und Geschlecht sehen nur Personen mit `seminars.manage`.
4a. **Teamvorschlag:** Nach dem Stichtag zeigt die Seite einen Vorschlag für die offenen Plätze. Er wählt Schritt für Schritt, wer am meisten zum Team beiträgt: noch nicht abgedeckte gesuchte Kompetenzen (3 Punkte je Kompetenz), Seminarleitung, solange das Team noch keine hat (4 Punkte), und Erfahrung aus durchgeführten Seminaren (0,5 je Seminar, höchstens 5). Gleichstand entscheidet die frühere Interessenbekundung. Personen mit Terminüberschneidung werden nicht vorgeschlagen. **Alter und Geschlecht fließen bewusst nicht in den Vorschlag ein**; er nennt je Person die Gründe. „Vorschlag übernehmen“ nimmt die Vorgeschlagenen ins Team auf und benachrichtigt sie, die Koordination kann die Auswahl vorher und nachher einzeln ändern.
5. **Entscheidung:** „Ins Team“ geht nur, solange der Bedarf nicht gedeckt ist. Die Person bekommt eine E-Mail (im Team: mit Schule und Terminen; nicht berücksichtigt: nur Titel und ein Hinweis auf die Kriterien). Ist das Team vollständig, weist die Seite darauf hin, das Seminar auf „Bestätigt“ zu setzen. Wird ein Seminar **abgesagt**, erfahren es alle mit Interesse und alle im Team per E-Mail.
6. **Kalender:** Teamende laden ihre Termine als Kalenderdatei (`/teamende/seminare/kalender.ics`) herunter.

**Profil der Teamenden:** Kompetenzen (Katalog in `config/portal.php` unter `team.competences`), Erfahrungen, Erfahrung in der Seminarleitung und die **freiwillige** Angabe zum Geschlecht (weiblich, männlich, divers oder keine Angabe). Sichtbar nur für die Person selbst und die Koordination, nur für die Teamzusammenstellung. Der Seminarbereich weist Teamende auf ein leeres Profil hin.

**Verlauf und Protokoll:** Interesse, Rückzug, Aufnahme und Nicht-Berücksichtigung stehen mit Namen im Verlauf des Seminars (nur für die Koordination sichtbar). Das allgemeine Protokoll bekommt `seminar.team_decided` nur mit Seminar und Entscheidung, ohne Namen; Profil- und Notizinhalte stehen nie darin.

Tabellen: `seminar_applications` (Seminar, Konto, Stand, Nachricht, Leitung, interne Notiz, Entscheidung), `team_profiles`, Spalten `seminars.team_needed/application_deadline/team_competences/deadline_notified_at`.

## Erinnerungen zur Einarbeitung

`php artisan onboarding:remind-team` (täglich geplant) schickt Teamende mit offener Einarbeitung eine E-Mail, **14 Tage nach Beginn**, dann alle **14 Tage**, **höchstens dreimal**
(`portal.onboarding.reminder`). Die Mail nennt nur die Zahl der offenen Schritte, nie welche. `--dry-run` zählt nur. Abgeschlossene Einarbeitungen und Konten ohne Teamende-Rolle bekommen nichts.

## Seminarnummer (Paket B)
Jedes Seminar bekommt beim Anlegen eine unveränderliche Nummer im Format `S-JJJJ-NNNN` (z. B. `S-2027-0042`). Das Jahr ist das Anlegejahr, der Zähler beginnt je Jahr bei 1 und vergibt eine Nummer nie ein zweites Mal. Das Format ist über `SEMINAR_NUMBER_FORMAT` in der `.env` änderbar (`{Y}` Jahr, `{N:4}` laufende Nummer mit vier Stellen).
- Sichtbar in der Seminarliste (erste Spalte, durchsuchbar auch mit Teilen wie `0042`), im Kopf der Seminarseite, im Honorar-Block der Seminarseite und als Platzhalter `{seminar_nr}` in Schreiben an Teamende.
- Vorhandene Seminare ohne Nummer: `php artisan seminars:number-existing` oder Systemsteuerung › „Seminarnummern nachtragen“. `portal:update` erledigt das automatisch.
- Neue Stammdaten am Seminar: Anzahl Klassen oder Gruppen, Räume und Hinweise zum Ort, Kostenstelle, verantwortliche Koordination.

## Ablauf eines Seminars (Stand 2026-12-29)

1. **Anfrage:** Die Schule stellt über ihren Zugang eine Anfrage, oder die Koordination legt das Seminar an (Status „Anfrage“).
2. **Schulvertrag:** Der Vertrag mit der Schule wird separat ausgehandelt. Er wird nicht im Portal hinterlegt; für das Seminar wird nur bestätigt, dass er vorliegt. Ohne Bestätigung kann das Seminar nicht ausgeschrieben werden.
3. **Details:** Termine mit Ort, erwartete Teilnehmende, Klassenstufe, Honorar je Person (vorher eingetragen). Status „In Planung“, dann „Terminiert“.
4. **Ausschreiben:** Die Koordination trägt Bedarf und Stichtag ein und schreibt das Seminar aus, sobald die Prüfliste grün ist (`SeminarReadiness`). Das Seminar muss dafür im Status „Terminiert“ stehen. Beim Ausschreiben erhalten alle aktiven Teamenden mit Konto, die Team-Mitteilungen nicht abbestellt haben, die Team-Ausschreibung per E-Mail (`SeminarPublishedMail`, direkter Versand); die Meldung nennt die Zahl der Empfänger. Zurückziehen ist möglich, solange niemand bestätigt ist.
5. **Teamende melden sich:** Sie bekunden Interesse und geben an, an welchen Tagen sie können. Standard ist jeder Tag. Mindestens ein Tag muss gewählt sein.
6. **Auswahl:** Nach dem Stichtag stellt die Koordination das Team zusammen (Vorschlag bevorzugt Teamende, die an allen Tagen können). Eine Person wird als Seminarleitung bestätigt.
7. **Information:** Bestätigte und abgelehnte Teamende werden per Mail informiert. Der Einsatzplan mit den Tagen geht erst an das Team, wenn jeder Termin besetzt ist, und nur auf Anstoß der Koordination.
8. **Unterlagen:** Die Koordination lädt die Unterlagen hoch und gibt geeignete für das bestätigte Team frei (Verträge, Angebote und Rechnungen bleiben intern).
9. **Bewertung:** Für Teamende, Schülerinnen und Schüler sowie Lehrkräfte gibt es Feedbacklinks. Die Koordination wählt je Gruppe den Bewertungsbogen.
10. **Bericht:** Die Seminarleitung trägt nach dem letzten Termin den Bericht mit festen Feldern ein und reicht ihn ein. Der Abschluss prüft den Bericht. Bestätigte Seminare werden nach dem letzten Termin automatisch auf „Durchgeführt“ gesetzt.

Umgesetzt im Portal: Vertragsstand an der Schule, Bestätigung am Seminar, Prüfliste und Ausschreibung, Tage bei der Bewerbung, Seminaransicht für das Team, freigegebene Unterlagen, Bewertungsbogen je Gruppe, Seminarbericht und automatischer Abschluss.
Erinnerung an die Seminarleitung einen Tag nach dem letzten Termin, solange der Bericht fehlt (einmal je Seminar). Der Einsatzplan an das Team ist umgesetzt.

## Zuständige Koordination und Anlage in Schritten

- **Koordination als Team** (`coordinations`, Pivot `coordination_user`, Verwaltung unter `/koordination/koordinationen`, Berechtigung `partners.manage`). Mitglieder sind Konten mit der Rolle Koordination.
- **Eine Schule gehört zu genau einer Koordination** (`partners.coordination_id`, Pflichtfeld im Schulformular). Eine Koordination betreut mehrere Schulen.
- **Seminar:** `seminars.coordination_id` wird beim Speichern aus der Schule übernommen. Bei einer Großveranstaltung wählt man die Koordination im Formular. Ohne Koordination der Schule wird das Seminar nicht angelegt; die Schulanfrage im Portal übernimmt die Koordination der Schule.
- Das frühere Feld „Verantwortliche Koordination“ (Einzelperson, `seminars.coordinator_user_id`) ist aus dem Formular entfernt. Alte Werte bleiben in der Datenbank, werden aber nicht mehr gesetzt.
- **Schulauswahl:** Zur Auswahl stehen nur Partnerschulen (Status aktiv, pausiert oder vergangen). Wer nur über die Koordination angemeldet ist, sieht nur die Schulen der eigenen Koordination (`SeminarScope`). Die Geschäftsstelle und der Vorstand sehen alle.
- **Anlegen in drei Schritten** (Serverseite, ohne JavaScript): 1. Schule und Leistung, 2. Details und Honorar, 3. Notiz und Prüfen. Die Eingaben werden je Schritt in der Sitzung zwischengespeichert (Schlüssel `seminar_draft`); beim Absenden wird das Seminar aus dem gesamten Entwurf angelegt. Fehlt ein Pflichtfeld, springt die Anlage zum betreffenden Schritt zurück. Beim Bearbeiten gibt es dieselben drei Seiten als Unterseiten (`/koordination/seminare/{id}/bearbeiten/{1|2|3}`, Tabs oben): Schule und Leistung, Details und Honorar, Notiz. Jede Seite speichert nur ihre eigenen Felder; die übrigen Angaben bleiben unverändert.
- **Pflege durch die Geschäftsstelle:** Die Seite „Koordinationen“ steht im Bereich Geschäftsstelle (Menüpunkt unter Geschäftsstelle). Ansehen, Anlegen und Bearbeiten (Name, E-Mail-Adresse, Mitglieder) braucht `coordinations.manage` (Geschäftsstelle, Vorstand). Die Rolle Koordination hat keinen Zugriff auf die Seite.
- **E-Mail der Koordination:** Pflichtfeld, gemeinsames Postfach des Teams. Die Nachrichten der Schulen zu den Seminaren dieser Koordination (Anfrage, Bestätigung, Rückmeldung) gehen an diese Adresse. Ohne Adresse gehen sie an alle Konten der Rolle Koordination.
