# 82 Qualifikationen (VP-01)

Stand: erste Fassung. Noch nicht auf dem echten System erprobt.

## Was es gibt

- Ein zentraler Katalog von Qualifikationen (Koordination › Teamende › „Qualifikationen“): Name, Beschreibung, aktiv/deaktiviert. Deaktivierte Qualifikationen lassen sich nicht mehr neu zuweisen, bleiben aber bei bereits zugeordneten Personen sichtbar.
- Die Zuweisung je Person geschieht auf der Einarbeitungsseite der Teamenden (Koordination › Teamende › Person öffnen), nicht im Katalog selbst: dort steht eine Tabelle der aktuell gültigen Qualifikationen mit Vergabedatum, vergebender Person und „Entziehen“, darunter ein Formular zum Zuweisen aus dem aktiven Katalog.
- Eine Qualifikation ist weder eine Rolle noch ein Inhaltsrecht. Sie ändert nichts an `role_assignments` und nichts an bestehenden Berechtigungsprüfungen (`Gate`/`can:`).
- Entzug löscht die Zuordnung nicht, sondern setzt `revoked_at` (wie bei Rollenzuordnungen). Die Historie bleibt für das Audit-Protokoll erhalten.
- Jede Qualifikation hat eine stabile öffentliche UUID, unabhängig vom internen Primärschlüssel – vorbereitet für den Abruf über die geplante OIDC-Schnittstelle (VP-02).
- Anlegen, Ändern, Deaktivieren/Reaktivieren, Zuweisen und Entziehen werden im Audit-Protokoll festgehalten (`qualification.created`, `.updated`, `.deactivated`, `.reactivated`, `.assigned`, `.revoked`).

## Berechtigung

Wiederverwendet aus der bestehenden Teamenden-Verwaltung, keine neue Capability:

- `team.view`: Katalog ansehen (Geschäftsstelle, Vorstand, Koordination).
- `team.manage`: Katalog pflegen sowie zuweisen/entziehen (Geschäftsstelle, Vorstand, Koordination).

## Noch offen

- VP-02: Qualifikationen als eigener OIDC-Scope/Claim für angebundene Dienste (liest `Qualifications::catalog()`/`forUser()`, die hierfür bereits vorbereitet sind).
- Massen-Zuweisung (z. B. nach einem Lehrgang für mehrere Personen gleichzeitig).
- Ablaufdatum je Zuweisung (zurzeit nur unbefristet, manuell entziehbar).
