# 82 Qualifikationen (VP-01, VP-02)

Stand: erste Fassung. Noch nicht auf dem echten System erprobt.

## Was es gibt

- Ein zentraler Katalog von Qualifikationen (Koordination › Teamende › „Qualifikationen“): Name, Beschreibung, aktiv/deaktiviert. Deaktivierte Qualifikationen lassen sich nicht mehr neu zuweisen, bleiben aber bei bereits zugeordneten Personen sichtbar.
- Die Zuweisung je Person geschieht auf der Einarbeitungsseite der Teamenden (Koordination › Teamende › Person öffnen), nicht im Katalog selbst: dort steht eine Tabelle der aktuell gültigen Qualifikationen mit Vergabedatum, vergebender Person und „Entziehen“, darunter ein Formular zum Zuweisen aus dem aktiven Katalog.
- Eine Qualifikation ist weder eine Rolle noch ein Inhaltsrecht. Sie ändert nichts an `role_assignments` und nichts an bestehenden Berechtigungsprüfungen (`Gate`/`can:`).
- Entzug löscht die Zuordnung nicht, sondern setzt `revoked_at` (wie bei Rollenzuordnungen). Die Historie bleibt für das Audit-Protokoll erhalten.
- Jede Qualifikation hat eine stabile öffentliche UUID, unabhängig vom internen Primärschlüssel.
- Anlegen, Ändern, Deaktivieren/Reaktivieren, Zuweisen und Entziehen werden im Audit-Protokoll festgehalten (`qualification.created`, `.updated`, `.deactivated`, `.reactivated`, `.assigned`, `.revoked`).

## Berechtigung

Wiederverwendet aus der bestehenden Teamenden-Verwaltung, keine neue Capability:

- `team.view`: Katalog ansehen (Geschäftsstelle, Vorstand, Koordination).
- `team.manage`: Katalog pflegen sowie zuweisen/entziehen (Geschäftsstelle, Vorstand, Koordination).

## OIDC-Schnittstelle für angebundene Systeme (VP-02)

Zwei neue, unabhängige Scopes (`App\Modules\Sso\Services\OidcClaims::SCOPES`):

- **`qualifications`** – Nutzer-Claim: `userinfo` und der ID-Token enthalten zusätzlich `"qualifications": [{"id": "<uuid>", "name": "..."}]`, die aktiven Qualifikationen des angemeldeten Kontos. Wie jeder andere Scope nur nach Zustimmung auf der Anmeldeseite.
- **`qualifications.catalog.read`** – kein Nutzer-Claim, sondern Zugriff auf einen eigenen Endpunkt: `GET /api/v1/qualifications` (wie `/oauth/userinfo` per `Authorization: Bearer <access_token>`, `auth:api`). Antwort: `{"qualifications": [{"id": "<uuid>", "name": "..."}]}`, nur aktive Einträge, unabhängig vom angemeldeten Konto. Gedacht für Dienste, die den gesamten Katalog kennen müssen (z. B. um ihre eigenen Rollen/Gruppen auf Qualifikationsnamen abzubilden), nicht nur die eines einzelnen Nutzers.
  - Zusätzlich zum Scope verlangt dieser Endpunkt, dass das Konto hinter dem Token **jetzt** eine Verwaltungsrolle hat (`administration`, `coordination` oder `education_coordination`) – der Katalog ist laut Entwicklungsauftrag kein allgemeiner Nutzer-Claim, sondern für Systeme gedacht, die im Auftrag der Verwaltung abfragen. Fehlt Scope oder Verwaltungsrolle: `403` (`insufficient_scope`). Gesperrtes Konto: `401` (`invalid_token`), wie bei `/oauth/userinfo`.

Beide Scopes stehen in `scopes_supported` der Discovery-Adresse, `qualifications` zusätzlich in `claims_supported`.

## Noch offen

- Massen-Zuweisung (z. B. nach einem Lehrgang für mehrere Personen gleichzeitig).
- Ablaufdatum je Zuweisung (zurzeit nur unbefristet, manuell entziehbar).
- VP-03: zentrales selektives Logout.
