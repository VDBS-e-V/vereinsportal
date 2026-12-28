# 74 Feedback: UI/UX-Bewertung aller Seiten

Stand: 2026-12-28. Bewertet werden alle Seiten des Feedback-Features auf Koordinations- und Antwortseite. Die Wertung ist eine Bewertung des Codes und der Struktur, nicht eines Browsers. Eine Sichtprüfung im Browser (Breite Desktop und Handy, Hell und Dunkel) steht noch aus und kann die Noten verschieben.

Skala: 1 bis 10. 10 ist sehr gut, 5 ist ausreichend, unter 5 braucht die Seite eine Überarbeitung.

---

## Übersicht

| # | Seite | Route | UI | UX |
|---|---|---|---|---|
| 1 | Feedbackformulare (Gruppen und Varianten) | `/koordination/feedback` | 7 | 6 |
| 2 | Variante importieren | `/koordination/feedback/importieren` | 7 | 6 |
| 3 | Fragen eines Formulars | `/koordination/feedback/{formular}/fragen` | 6 | 6 |
| 4 | Frage bearbeiten | `…/fragen/{frage}` | 7 | 7 |
| 5 | Vorschau des Formulars | `…/vorschau` | 7 | 6 |
| 6 | Antwortseite (öffentlich, mit Seiten) | `/feedback/{token}` | 7 | 6 |
| 7 | Danke-Seite | `/feedback/danke` | 6 | 7 |
| 8 | Link nicht offen, beendet, abgelaufen, voll | `/feedback/{token}` (Hinweis) | 6 | 7 |
| 9 | Feedback-Bereich auf der Seminarseite | `/koordination/seminare/{seminar}` (Abschnitt) | 6 | 5 |
| 10 | Aushang (Druckansicht) | `…/feedback/{link}/aushang` | 5 | 7 |
| 11 | Auswertung je Seminar | `/koordination/feedback-auswertung/seminar/{seminar}` | 6 | 5 |
| 12 | Feedback-Auswertung (Vergleich) | `/koordination/feedback-auswertung` | 7 | 6 |

Gesamt: UI 6,4 · UX 6,2.

---

## 1. Feedbackformulare (Gruppen und Varianten)

**Gefällt:** Die drei Gruppen stehen als eigene Abschnitte untereinander, jede mit ihren Varianten in einer Tabelle. Status als Abzeichen (aktiv oder aus). Das Feld „Neue Variante für …“ sitzt direkt unter der Tabelle der Gruppe und passt zur Aufgabe. Der Importknopf ist oben rechts.

**Stört:** Pro Zeile stehen bis zu fünf Textknöpfe (Fragen, Vorschau, Exportieren, Einschalten/Ausschalten). Das ist dicht und in der Breite schwer zu scannen. „Einschalten“ und „Ausschalten“ sind dieselbe Aktion, aber als Text-Knopf ohne Bestätigung, obwohl sie Auswahl je Seminar ändert. Der Status „aus“ steht grau neben den Varianten, ohne Erklärung, was das für bestehende Links bedeutet.

**Verbesserung:** Aktionen in ein Menü je Zeile oder zwei Gruppen (Bearbeiten, Teilen). Bei Ausschalten einen Hinweis zeigen, dass bestehende Links weiterlaufen.

---

## 2. Variante importieren

**Gefällt:** Die Seite erklärt in drei Punkten, was passiert (neue Variante, Gruppe bleibt, Fehler verwerfen alles). Dateiauswahl mit Größenhinweis.

**Stört:** Das Dateiformat wird nicht gezeigt; der Hinweis verweist nur auf den Export. Nach einem Fehler steht die Meldung am Dateifeld, die Frage mit dem Fehler wird aber nicht hervorgehoben. Keine Vorschau vor dem Import (Gruppe, Anzahl der Fragen).

**Verbesserung:** Vorschau nach dem Hochladen (Gruppe, Titel, Fragenzahl), dann bestätigen. Beispielsdatei als Download.

---

## 3. Fragen eines Formulars

**Gefällt:** Die Seite ist in Blöcke gegliedert: Kopf, Fragen-Tabelle, Neue Frage, Zurücksetzen. Die Spalte „Angaben“ fasst Typ-Einstellungen knapp zusammen (z. B. „4 Antworten, Dropdown“). Der Hauptknopf jeder Zeile führt direkt in die Bearbeitung.

**Stört:** Die Seite ist lang, weil vier Blöcke untereinander stehen. Der Platz einer Frage lässt sich nur über eine Zahl ändern; Hochziehen fehlt. Die Gruppe steht nicht sichtbar als Überschrift über den Fragen, obwohl sie die Seiten bestimmt.

**Verbesserung:** Gruppen als Zwischenzeilen in der Tabelle zeigen. Platz per Pfeiltasten im Tabellenkopf oder per Ziehen. „Zurücksetzen“ und „Neue Frage“ in eine Seitenleiste.

---

## 4. Frage bearbeiten

**Gefällt:** Die Seite zeigt nur die Angaben des gewählten Fragetyps (Abschnitte blenden sich ein und aus). Antworten als Zeilen mit Hinzufügen und Entfernen. Fehler kommen oben als Hinweis. Der Typwechsel ist der erste Schritt und damit klar.

**Stört:** Die Skala-Beschriftungen sind noch ein Textfeld „eine pro Stufe“ und nicht als Zeilen wie die Antworten. Der Platz ist eine Zahl. Ohne Browser nicht sichtbar, ob die Abschnitte beim Wechsel ruckeln.

**Verbesserung:** Beschriftungen als Zeilen wie die Antworten. Den Platz über die Übersicht ändern lassen.

---

## 5. Vorschau des Formulars

**Gefällt:** Gleicher Aufbau wie die echte Antwortseite; ein Hinweisfeld erklärt, dass nichts abgeschickt werden kann. Seiten mit Schritt-Anzeige.

**Stört:** In der Vorschau fehlt der Absenden-Knopf ganz, auch auf der letzten Seite; das ist beabsichtigt, wird aber nicht erklärt. Ob der Schieberegler richtig funktioniert, sieht man nur mit JavaScript.

**Verbesserung:** Eine Schaltfläche „Zurück zur Bearbeitung“ oben in der Vorschau.

---

## 6. Antwortseite (öffentlich)

**Gefällt:** Seiten mit Schritt-Anzeige und Titel je Seite; die Einleitung oben. Schieberegler mit Zahlen und Beschriftungen unter der Skala, Emojis als große Auswahl. Der Hinweis zum Datenschutz steht unten.

**Stört:** Der Schieberegler ist bis zur ersten Bewegung leer („Noch keine Angabe“). Viele Menschen wissen das nicht und sehen eine Frage, die sie nicht beantworten können, wenn sie nicht ziehen. Auf dem Handy sind die Beschriftungen unter der Skala eng. Die Schritt-Anzeige hat bei vielen Seiten viele Punkte.

**Verbesserung:** Den Regler mit der Mitte vorbelegen und die Angabe „Noch keine Angabe“ durch eine Schaltfläche „Antworten“ ersetzen, oder den Regler sichtbar leer lassen und einen Hinweis „Zum Antworten tippen“ zeigen. Die Schritt-Anzeige auf Handys verkürzen.

---

## 7. Danke-Seite

**Gefällt:** Kurz, freundlich, anonymer Hinweis.

**Stört:** Es gibt keinen Hinweis, was als Nächstes passiert oder wo man die Ergebnisse sieht. Wenn die Seite in einem Browser ohne Fenster-Schließen geöffnet ist, bleibt nur der Text.

**Verbesserung:** Einen Satz zu den nächsten Schritten, z. B. „Die Ergebnisse werden zusammengefasst und an die Koordination gegeben.“

---

## 8. Link nicht offen, beendet, abgelaufen, voll

**Gefällt:** Jeder Zustand hat einen eigenen Titel und einen Satz, was zu tun ist. Ton freundlich, ohne Schuldzuweisung.

**Stört:** Die Seite enthält keinen Hinweis, wen man bei Fragen anspricht; „Bitte prüfen Sie den Link“ ist für Schüler:innen unscharf.

**Verbesserung:** Einen Kontakt angeben (Name der Koordination). Die Sprache für Schüler:innen einfacher fassen.

---

## 9. Feedback-Bereich auf der Seminarseite

**Gefällt:** Der Hinweis oben erklärt das Prinzip (ein Link, viele Antworten, anonym). Die Links stehen mit Zustand, Zeitraum, Anzahl der Antworten und Aushang-Link in einer Tabelle. Beenden per Sammelaktion. Das Formular zum Anlegen ist klar nach Abschnitten gegliedert (Für wen, Bogen je Gruppe, Zeitraum und Höchstzahl).

**Stört:** Die Tabelle hat sechs Spalten, die Adresse steht lang und ungebrochen in der Zelle. Das Anlegen ist mit fünf Abschnitten lang; „Bogen für …“ erscheint nur bei mehr als einer Variante, ohne Erklärung, dass sonst die erste gilt (der Abschnittstext sagt es, ist aber unter der Überschrift leicht zu übersehen). Die Gruppenwahl als Kontrollkästchen mit Standard „SuS“ ist nicht offensichtlich.

**Verbesserung:** Die Adresse kürzen mit Kopierknopf. Das Formular zum Anlegen in einen eigenen Dialog. Bei nur einer Variante einen Hinweis „Es gilt: Fragebogen XY“ zeigen.

---

## 10. Aushang (Druckansicht)

**Gefällt:** Druckt sauber auf A4, QR-Code und Adresse sind groß, eine Druckschaltfläche in der Ansicht.

**Stört:** Die Seite ist bewusst ohne Designsystem gestaltet (Schwarz-Weiß, eigene Schrift). Das passt zum Aushang, sieht aber nicht nach VDBS aus. Der Text spricht Schüler:innen an, aber auch Lehrkräfte bekommen denselben Aushang.

**Verbesserung:** Ein Aushang je Gruppe mit passendem Text. Das VDBS-Logo einfügen.

---

## 11. Auswertung je Seminar

**Gefällt:** Pro Link ein Block mit Titel, Anzahl der Antworten und den Ergebnissen. Die Rücklaufquote steht im Kopf des Links.

**Stört:** Verteilungen stehen als Textlisten („1 (trifft gar nicht zu): 3“). Ohne Balken sieht man Schwerpunkte nicht. Die Anonymisierung nutzt das native `confirm()` des Browsers statt des Bestätigungsdialogs des Designsystems. Die Auswahlfelder zum Anonymisieren stehen einzeln unter jedem Block und wirken beiläufig, obwohl die Aktion unumkehrbar ist.

**Verbesserung:** Balken für Verteilungen. Anonymisieren über den Dialog des Designsystems mit Vorschau, wie viele Antworten betroffen sind. Die Auswahl gesammelt oben.

---

## 12. Feedback-Auswertung (Vergleich)

**Gefällt:** Filter als Werkzeugleiste mit Jahr, Leistung, Schule und Gruppe; Stat-Kacheln für die Durchschnitte je Gruppe; Tabelle mit Rücklauf und Anzahl; CSV-Export.

**Stört:** Die Kacheln zeigen einen Durchschnitt ohne Skalenbezug („4,2“ von was?). Die Durchschnitte mischen Fragen verschiedener Formulare. Die Spalte „Archiv“ ist nur bei archivierten Links gefüllt, obwohl sie für alle Zeilen wichtig ist.

**Verbesserung:** Skalenbezug in den Kacheln („von 5“). Einen Hinweis, dass die Durchschnitte über alle Skalen-Fragen gemittelt werden.

---

## Querschnittsthemen

1. **Dialoge:** Die Anonymisierung verwendet das native `confirm()`. Alle anderen Bestätigungen laufen über das Designsystem. Vereinheitlichen.
2. **Verteilungen:** Überall Textlisten statt Balken. Einheitlicher Balken-Baustein.
3. **Schieberegler:** Die leere Anfangsstellung ist der größte Stolperstein der Antwortseite.
4. **Dichte:** Tabellen mit vielen Textknöpfen pro Zeile (Formulare, Seminar-Links). Aktionsmenüs einführen.
5. **Sprache:** Die Antwortseiten sprechen Schüler:innen und Lehrkräfte mit demselben Text an. Gruppenspezifische Texte prüfen.
6. **Barrierefreiheit:** Nicht geprüft. Vor dem Rollout Tastaturbedienung und Screenreader testen, besonders Schieberegler und Repeater.

## Nächste Schritte

1. Sichtprüfung im Browser auf Desktop und Handy, hell und dunkel.
2. Schieberegler mit Mitte-Vorbelegung oder Antwort-Schaltfläche.
3. Anonymisieren über den Dialog des Designsystems.
4. Balken-Baustein für Verteilungen.
5. Aktionsmenüs für Formulare und Seminar-Links.

---

## Stand nach der Überarbeitung (2026-12-28)

Umgesetzt: Schieberegler mit Anzeige „von N“ und Hinweis, dass ohne Bewegung nichts gesetzt wird; Danke- und Sperrseite mit nächsten Schritten; Vorschau mit Weg zurück zur Bearbeitung; Balken statt Textlisten bei allen Verteilungen; Durchschnitte mit Skalenbezug; Anonymisieren über den Bestätigungsdialog mit Auswahl der Links; Adressen zum Kopieren; Hinweis, welche Variante je Gruppe gilt; Aushang je Gruppe; Formular zum Anlegen von Links und Titel der Fragen-Übersicht eingeklappt; Aktionsmenü bei den Varianten; Aufbau der Importdatei auf der Importseite.

| # | Seite | UI | UX | Offen |
|---|---|---|---|---|
| 1 | Feedbackformulare | 8 | 8 | — |
| 2 | Variante importieren | 8 | 7 | Keine Vorschau vor dem Speichern |
| 3 | Fragen eines Formulars | 8 | 8 | Platz nur über Zahl |
| 4 | Frage bearbeiten | 7 | 7 | Skala-Beschriftungen noch als Textfeld, nicht als Zeilen |
| 5 | Vorschau | 8 | 8 | — |
| 6 | Antwortseite | 8 | 7 | Schieberegler bleibt leer, bis er bewegt wird |
| 7 | Danke-Seite | 7 | 8 | Ergebnisse bleiben ohne Link |
| 8 | Zustandsseiten | 7 | 8 | Kein Ansprechpartner je Seminar angezeigt |
| 9 | Feedback-Bereich Seminar | 8 | 8 | — |
| 10 | Aushang | 7 | 8 | Kein Logo, Schwarz-Weiß bewusst |
| 11 | Auswertung je Seminar | 8 | 8 | — |
| 12 | Auswertung Vergleich | 8 | 8 | — |

Ehrlicher Hinweis: Diese Bewertungen beruhen weiter auf dem Code. Ohne Sichtprüfung im Browser sind sie nicht belegt. Seiten mit einer 7 oder einer Schwäche bei der UX sind damit noch nicht sicher bei 8.
