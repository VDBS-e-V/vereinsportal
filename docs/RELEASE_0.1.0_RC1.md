# Release-Kandidat v0.1.0-rc.1

Status: Vorbereitung; keine Staging- oder Produktionsfreigabe.

## Build

Nach Merge den konkreten main-SHA festhalten und CI/Security für diesen Stand prüfen. Unter Actions → Build Release Package → Run workflow die Version v0.1.0-rc.1 und den vollständigen SHA als ref eingeben. ZIP und Workflow-Run dokumentieren; Artefakt außerhalb der 14-tägigen Aufbewahrung sichern. Das identische Paket in Staging und später gegebenenfalls Produktion verwenden.

## Migrationen und Betrieb

- Vor Upgrade konsistentes Backup von Datenbank, privatem Storage, OAuth-Schlüsseln und Konfiguration erstellen; Restore praktisch testen.
- Migrationen zuerst mit einer Kopie der Bestandsdatenbank erproben. Insbesondere Umzug der Vorstandsaufgaben und neue OAuth-Einstellungen/Zustimmungen prüfen.
- Bestehende Client-IDs, Geheimnisse, APP_KEY, OAuth-Schlüssel, private Dokumente und Uploads erhalten.
- Paketprüfung vor Migration/Cache-Änderungen ausführen: php artisan portal:verify-release.
- PHP 8.4.1+, benötigte Erweiterungen, HTTPS, APP_DEBUG=false, Queue, Scheduler und Mailpfad prüfen.
- Hosting-Dokumentation widerspricht sich hinsichtlich VPS und Webhosting; Zielarchitektur vor produktivem Deployment bestätigen.

## Abnahme (offen)

- [ ] CI und Security für finalen main-SHA
- [ ] Release-ZIP gebaut und gesichert
- [ ] Fachliche Beta-Abnahme und Browser-/Barrierefreiheitsprüfung
- [ ] Staging-Upgrade mit Bestandsdaten und Backup/Restore
- [ ] Login, Verwaltung, Vorstand, Aufgaben, Mail und private Dokumente
- [ ] MethodenMatrix: Authorization Code + PKCE, Scopes, Katalog, Rollenentzug, Refresh und Widerruf
- [ ] Gleichzeitiger Widerruf und Token-Austausch; parallele Nonces
- [ ] Externe Abmeldung in MethodenMatrix, Moodle und Nextcloud einschließlich CSP und Cookie-Regeln; bestehender OIDC-End-Session-Endpunkt separat prüfen
- [ ] Datenschutztexte fachlich/rechtlich freigegeben
- [ ] Health Check, Monitoring, Queue, Scheduler und Rollback
- [ ] Release-Tag und GitHub-Prerelease erst nach dokumentierter Freigabe

Siehe docs/06_PHASE_6_RELEASE_PROZESS.md und docs/07_PHASE_7_PRODUKTIV_CHECKLISTE.md.
