# Design-Pakete (Werkzeug)

Die ausführliche Anleitung steht in der Design-Bibliothek unter `/design/anleitung` (View `resources/views/design-library/anleitung.blade.php`, Route `design-library.anleitung`) - wie die übrige Bibliothek nur für angemeldete Personen mit der Berechtigung `design.view` (bis 2026-12 war sie unter der separaten, öffentlichen Route `/design-pakete` erreichbar; wegen der Namensnähe zu `/design/pakete` und zur einheitlichen Zugriffsregel in die Bibliothek verschoben).

Kurz: `php artisan design:package <name>` legt ein Paket an, `php artisan design:component <paket> <name>` eine Komponente mit Blade, CSS, Beispielseite, Manifest-Eintrag und Test, `php artisan design:check [paket]` prüft alles. Die Logik steckt in `App\Modules\DesignLibrary\Support\DesignScaffolder` (getestet in `tests/Feature/DesignLibrary/DesignScaffolderTest.php`), die Vorlagen in `stubs/design/`, die Manifeste in `app/Modules/DesignLibrary/Packages/`. Die `Registry` der Design-Bibliothek liest die Manifeste ein.

Die vorhandenen zwölf Pakete sind mit `design:adopt` in die Struktur aufgenommen (Manifeste in `app/Modules/DesignLibrary/Packages/`, Felder `adopted`, `redesign`, `blade`, `css`, `entries`). Die Übersicht mit dem Stand der Umgestaltung steht auf der Startseite der Bibliothek (`/design`, Abschnitt „Pakete und Stand der Umgestaltung“ - bis 2026-12 eine eigene Seite unter `/design/pakete`, jetzt dort eingegliedert); `design:status` zeigt und setzt ihn.

`php artisan design:docs <paket> <name>` legt zusätzlich zur Beispielseite eine ausführlichere
Erklärseite an (Wofür, wann verwenden/wann nicht, Eigenschaften-Tabelle, Barrierefreiheit) unter
`resources/views/design-library/docs/<paket>-<name>.blade.php`, erreichbar unter
`/design/<paket>-<name>-doku`. Die generierte Datei enthält nur Platzhalter und muss von Hand mit
echtem Inhalt gefüllt werden. Auf der Beispielseite erscheint dann automatisch ein Link „Ausführliche
Erklärung“ (siehe `App\Modules\DesignLibrary\Support\Registry::docSlugFor()`).
