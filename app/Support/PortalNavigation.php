<?php

namespace App\Support;

use App\Modules\Access\Models\User;
use App\Modules\AccessGovernance\Enums\RoleKey;
use App\Modules\AccessGovernance\Support\Capabilities;
use App\Modules\WebControl\Services\WebLocks;
use App\Modules\WebControl\Services\WebMenu;
use Illuminate\Support\Str;

/**
 * Der Bereichskatalog des Portals: Jede Seite gehört zu genau einem Bereich (PortalAreas).
 *
 * Kopfbereich, Zeile 1: die Bereiche, die der Nutzer sehen darf. Zeile 2: die Seiten des aktuellen Bereichs.
 * Der Bereich wechselt nur durch Klick auf einen Bereich in Zeile 1. Links aus einem Bereich in einen anderen sind
 * Ausnahmen und werden nur nach Abstimmung mit Begründung zugelassen (docs/43_BEREICHE.md).
 *
 * Ein Bereich erscheint, wenn der Nutzer eine der Rollen des Bereichs hat (das Vorstandsmitglied sieht alle) UND mindestens
 * eine Seite des Bereichs sehen darf. Ein Bereich ohne Seiten erscheint nicht. Jede Seite bleibt zusätzlich durch ihre
 * Berechtigung (can) und serverseitig geschützt; der Katalog entscheidet nur, was dargestellt wird.
 *
 * Die Menüs der Zeile 2 kommen aus der Datenbank (WebMenu, Web Controll → Headers); der Katalog liefert dafür Seiten, Berechtigungen
 * und Routenmuster und den Startinhalt. Neue Seite: unter "pages" des richtigen Bereichs eintragen (label, route, match, can);
 * sie erscheint im Menü, sobald sie im Editor gewählt wird. Neuer Bereich: nur über PortalAreas.
 */
final class PortalNavigation
{
    /**
     * Seiten: label, route, match (Routenmuster für "aktuell" und die Bereichszuordnung; null = nie aktuell, z. B. ein Anker auf
     * einer anderen Seite), can (Berechtigung; ohne can ist die Seite öffentlich oder für alle Angemeldeten), fragment (Anker),
     * children (Untermenü, gleiche Form).
     *
     * @return array<string, array{roles: list<RoleKey>, routes?: list<string>, pages: list<array<string, mixed>>}>
     */
    public static function catalog(): array
    {
        return [
            PortalAreas::Start->value => [
                'home' => 'home',
                'roles' => [],
                'routes' => ['home', 'join.*', 'events.public.*', 'articles.public.*', 'pages.show'],
                'pages' => [
                    ['label' => 'Über das Portal', 'route' => 'portal.about', 'match' => 'portal.about', 'children' => [
                        ['label' => 'Zugang zum Portal', 'route' => 'portal.access', 'match' => 'portal.access*'],
                        ['label' => 'FAQ', 'route' => 'portal.about', 'fragment' => 'portal-faq', 'match' => null],
                    ]],
                    ['label' => 'Kontakt', 'route' => 'portal.contact', 'match' => 'portal.contact*'],
                ],
            ],
            PortalAreas::Konto->value => [
                'home' => 'account.home',
                'roles' => [],
                'routes' => ['account.*'],
                'pages' => [
                    ['label' => 'Übersicht', 'route' => 'account.home', 'match' => 'account.home'],
                    ['label' => 'Profil', 'group' => true, 'unless' => 'school.area', 'route' => 'account.profile', 'children' => [
                        ['description' => 'So sehen andere dein Profil.', 'label' => 'Mein Profil', 'route' => 'account.profile', 'match' => 'account.profile'],
                        ['description' => 'Anzeigename, Foto und Kurzvorstellung.', 'label' => 'Profil bearbeiten', 'route' => 'account.profile.edit', 'match' => 'account.profile.edit'],
                        ['description' => 'Wer welche Angabe sehen darf.', 'label' => 'Sichtbarkeit', 'route' => 'account.profile.visibility', 'match' => 'account.profile.visibility*'],
                    ]],
                    ['description' => 'Name, Geburtsdatum und Anschrift.', 'label' => 'Stammdaten', 'route' => 'account.data', 'match' => 'account.data*'],
                    ['label' => 'Anmeldung', 'group' => true, 'route' => 'account.email', 'children' => [
                        ['description' => 'Adresse für Anmeldung und Mitteilungen.', 'label' => 'E-Mail', 'route' => 'account.email', 'match' => 'account.email*'],
                        ['description' => 'Passwort ändern.', 'label' => 'Passwort', 'route' => 'account.password', 'match' => 'account.password*'],
                        ['description' => 'Authentifizierungs-App, E-Mail-Code und Wiederherstellungscodes.', 'label' => 'Zwei-Faktor', 'route' => 'account.security.index', 'match' => 'account.security.*'],
                        ['description' => 'Wo dein Konto angemeldet ist.', 'label' => 'Sitzungen', 'route' => 'account.sessions', 'match' => 'account.sessions*'],
                    ]],
                    ['description' => 'Systeme, bei denen dich über das Portal angemeldet haben.', 'label' => 'Verbundene Anwendungen', 'route' => 'account.apps', 'match' => 'account.apps*'],
                    ['description' => 'deine Rollen und die Bereiche, die dir offenstehen.', 'label' => 'Rollen & Bereiche', 'route' => 'account.roles', 'match' => 'account.roles'],
                    ['label' => 'Einstellungen', 'group' => true, 'route' => 'account.notifications', 'children' => [
                        ['description' => 'Welche E-Mails Sie vom Portal bekommen.', 'label' => 'Benachrichtigungen', 'route' => 'account.notifications', 'match' => 'account.notifications*'],
                        ['description' => 'Hell, dunkel oder wie das Gerät.', 'label' => 'Darstellung', 'route' => 'account.appearance', 'match' => 'account.appearance'],
                    ]],
                    ['description' => 'Konto löschen.', 'label' => 'Daten & Löschung', 'route' => 'account.deletion', 'match' => 'account.deletion*'],
                ],
            ],
            PortalAreas::Vorstand->value => [
                'home' => 'board.overview',
                'roles' => [RoleKey::BoardMember],
                'pages' => [
                    ['label' => 'Übersicht', 'route' => 'board.overview', 'match' => 'board.overview', 'can' => 'memberships.view'],
                    ['label' => 'Mitgliedschaften', 'route' => 'membership.index', 'match' => 'membership.*', 'can' => 'memberships.view', 'children' => [
                        ['label' => 'Willkommenspaket', 'route' => 'onboarding.member', 'match' => 'onboarding.member*', 'can' => 'memberships.view'],
                    ]],
                    ['description' => 'E-Mails an Mitglieder und andere Gruppen, frei oder mit Vorlage.', 'label' => 'Rundschreiben', 'route' => 'mailings.board.index', 'match' => 'mailings.board.*', 'can' => 'mailings.members'],
                    ['description' => 'Vorstandssitzungen planen, Tagesordnung, Anwesenheit und Protokoll, mit Kalender-Abo.', 'label' => 'Sitzungen', 'route' => 'board.meetings.index', 'match' => 'board.meetings.*', 'can' => 'board.meetings'],
                    ['description' => 'Alle Beschlüsse des Vorstands, nummeriert und durchsuchbar.', 'label' => 'Beschlüsse', 'route' => 'board.resolutions.index', 'match' => 'board.resolutions.*', 'can' => 'board.meetings'],
                    ['label' => 'Berichte', 'route' => 'board.reports', 'match' => 'board.reports*', 'can' => 'reports.view'],
                ],
            ],
            PortalAreas::Mitglieder->value => [
                'home' => 'member.home',
                'roles' => [RoleKey::Member],
                'routes' => ['member.documents.*'],
                'pages' => [
                    ['label' => 'Übersicht', 'route' => 'member.home', 'match' => 'member.home', 'can' => 'member.area'],
                    ['description' => 'Status, Beitritt und Austritt deiner Mitgliedschaft.', 'label' => 'Mitgliedschaft', 'route' => 'member.membership', 'match' => 'member.membership', 'can' => 'member.area'],
                    ['description' => 'Auslagen und Fahrtkosten für dein Engagement erstatten lassen.', 'label' => 'Anträge', 'route' => 'member-forms.index', 'match' => 'member-forms.*', 'can' => 'forms.submit_member'],
                ],
            ],
            PortalAreas::Teamende->value => [
                'home' => 'team.home',
                'roles' => [RoleKey::Team],
                'routes' => ['onboarding.documents.*'],
                'pages' => [
                    ['label' => 'Übersicht', 'route' => 'team.home', 'match' => 'team.home', 'can' => 'seminars.apply'],
                    ['description' => 'Seminare mit Stichtag, dein Interesse und dein Team.', 'label' => 'Seminare', 'route' => 'seminar-applications.index', 'match' => 'seminar-applications.*', 'can' => 'seminars.apply'],
                    ['description' => 'deine Angaben für die Teamzusammenstellung.', 'label' => 'Profil', 'route' => 'team-profile.edit', 'match' => 'team-profile.*', 'can' => 'seminars.apply'],
                    ['description' => 'deine Schritte der Einarbeitung.', 'label' => 'Einarbeitung', 'route' => 'team-self.index', 'match' => 'team-self.*', 'can' => 'team.onboarding'],
                    ['description' => 'Auslagen und Fahrtkosten zu deinen Seminaren erstatten lassen.', 'label' => 'Anträge', 'route' => 'team-forms.index', 'match' => 'team-forms.*', 'can' => 'forms.submit_team'],
                    ['description' => 'Steuernummer, Umsatzsteuer und Bankverbindung für deine Verträge.', 'label' => 'Vertragsdaten', 'route' => 'contractor.edit', 'match' => 'contractor.*', 'can' => 'seminars.apply'],
                ],
            ],
            PortalAreas::Mitarbeitende->value => [
                'home' => 'employee.home',
                'roles' => [RoleKey::Employee, RoleKey::ManagingDirector, RoleKey::Treasury],
                'pages' => [
                    ['label' => 'Übersicht', 'route' => 'employee.home', 'match' => 'employee.home', 'can' => 'employee.area'],
                    ['description' => 'Kostenrückerstattung, Fahrtkosten und Bestellungen.', 'label' => 'Anträge', 'route' => 'employee-forms.index', 'match' => 'employee-forms.*', 'can' => 'forms.submit'],
                ],
            ],
            PortalAreas::Schulen->value => [
                'home' => 'school.home',
                'roles' => [RoleKey::School],
                'routes' => ['school.seminars.*'],
                'pages' => [
                    ['label' => 'Übersicht', 'route' => 'school.home', 'match' => 'school.home', 'can' => 'school.area'],
                    ['label' => 'Seminar anfragen', 'route' => 'school.requests.create', 'match' => 'school.requests.*', 'can' => 'school.area'],
                    ['label' => 'Veranstaltungen', 'route' => 'school.events.index', 'match' => 'school.events.*', 'can' => 'school.area'],
                ],
            ],
            PortalAreas::Koordination->value => [
                'home' => 'coordination.home',
                'roles' => [RoleKey::Coordination, RoleKey::AdministrationStaff, RoleKey::EducationCoordination],
                'routes' => ['contracts.show', 'contracts.edit', 'contracts.print'],
                'pages' => [
                    ['label' => 'Übersicht', 'route' => 'coordination.home', 'match' => 'coordination.home'],
                    ['description' => 'Partnerschulen, Ansprechpersonen und Anfragen.', 'label' => 'Schulen', 'route' => 'partners.index', 'match' => 'partners.*', 'can' => 'partners.view'],
                    ['description' => 'Teamende und ihre Einarbeitung.', 'label' => 'Teamende', 'route' => 'team-onboarding.index', 'match' => 'team-onboarding.*', 'can' => 'team.view'],
                    ['description' => 'Zentraler Katalog der Qualifikationen von Teamenden.', 'label' => 'Qualifikationen', 'route' => 'qualifications.index', 'match' => 'qualifications.*', 'can' => 'team.view'],
                    ['description' => 'Seminare planen, Bewerbungen sichten, Teams zusammenstellen.', 'label' => 'Seminare', 'route' => 'seminars.index', 'match' => 'seminars.*', 'can' => 'seminars.view'],
                    ['description' => 'Abgeschlossene Seminare mit Kennzahlen und CSV-Export.', 'label' => 'Statistik', 'route' => 'seminar-stats.index', 'match' => 'seminar-stats.*', 'can' => 'seminars.view'],
                    ['description' => 'Fragebögen für Schulklassen, Lehrkräfte und Teamende bearbeiten.', 'label' => 'Feedbackformulare', 'route' => 'feedback-forms.index', 'match' => 'feedback-forms.*', 'can' => 'feedback.manage'],
                    ['description' => 'Rückmeldungen zu Seminaren auswerten und vergleichen.', 'label' => 'Feedback-Auswertung', 'route' => 'feedback-eval.index', 'match' => 'feedback-eval.*', 'can' => 'feedback.view'],
                    ['description' => 'E-Mails an Teamende zu anstehenden Seminaren.', 'label' => 'Mitteilungen an Teamende', 'route' => 'mailings.team.index', 'match' => 'mailings.team.*', 'can' => 'mailings.team'],
                    ['description' => 'E-Mails an Teamende, Schulen, Koordination und Bildungsreferenten.', 'label' => 'Rundschreiben', 'route' => 'mailings.coordination.index', 'match' => 'mailings.coordination.*', 'can' => 'mailings.send_limited'],
                    ['description' => 'Vertragstext, Vereinsdaten und Verträge der Seminare.', 'label' => 'Verträge', 'route' => 'contracts.admin.index', 'match' => 'contracts.admin.*', 'can' => 'contracts.manage'],
                    ['description' => 'Word-Vorlagen mit Platzhaltern für Schreiben an Schulen und Teamende.', 'label' => 'Briefvorlagen', 'route' => 'letters.index', 'match' => 'letters.*', 'can' => 'letters.use'],
                    ['description' => 'Veranstaltungen, Anmeldungen und Nachrichten.', 'label' => 'Veranstaltungen', 'route' => 'events.admin.index', 'match' => 'events.admin.*', 'can' => 'events.view'],
                ],
            ],
            PortalAreas::Geschaeftsstelle->value => [
                'home' => 'office.home',
                'roles' => [RoleKey::AdministrationStaff, RoleKey::Administration, RoleKey::ManagingDirector, RoleKey::Treasury],
                'routes' => ['forms-office.*', 'coordinations.*'],
                'pages' => [
                    ['label' => 'Übersicht', 'route' => 'office.home', 'match' => 'office.home'],
                    ['label' => 'Personen & Zugang', 'group' => true, 'route' => 'admin.users.index', 'children' => [
                        ['description' => 'Konten, Rollen und Sicherheit.', 'label' => 'Nutzer', 'route' => 'admin.users.index', 'match' => 'admin.users.*', 'can' => 'users.view'],
                        ['description' => 'Anträge auf Zugang zum Portal.', 'label' => 'Zugangsanträge', 'route' => 'access-requests.index', 'match' => 'access-requests.*', 'can' => 'access_requests.view'],
                        ['description' => 'Personen und ihre Kontaktdaten.', 'label' => 'Personen', 'route' => 'admin.people.index', 'match' => 'admin.people.*', 'can' => 'people.view'],
                        ['description' => 'Importierte Mailingliste und persönliche Zugänge für Bewerbungen.', 'label' => 'Teamkontakte', 'route' => 'contacts.index', 'match' => 'contacts.*', 'can' => 'contacts.manage'],
                    ]],
                    ['description' => 'Anträge prüfen, freigeben und die Sammelliste für die Auszahlung erstellen.', 'label' => 'Anträge', 'route' => 'forms-office.index', 'match' => 'forms-office.*', 'can' => 'forms.view'],
                    ['description' => 'Teams, die je einer Schule zugeordnet sind, mit ihrer E-Mail-Adresse und den Mitgliedern.', 'label' => 'Koordinationen', 'route' => 'coordinations.index', 'match' => 'coordinations.*', 'can' => 'coordinations.manage'],
                    ['label' => 'Inhalte', 'group' => true, 'route' => 'articles.admin.index', 'children' => [
                        ['description' => 'Artikel für Startseite und Artikelliste.', 'label' => 'Artikel', 'route' => 'articles.admin.index', 'match' => 'articles.admin.*', 'can' => 'articles.manage'],
                        ['description' => 'Rechtstexte und andere Seiten.', 'label' => 'Seiten', 'route' => 'pages.admin.index', 'match' => 'pages.admin.*', 'can' => 'pages.manage'],
                        ['description' => 'E-Mails an Gruppen wie Teamende, Schulen oder Koordination.', 'label' => 'Rundschreiben', 'route' => 'mailings.office.index', 'match' => 'mailings.office.*', 'can' => 'mailings.send'],
                        ['description' => 'Gespeicherte Empfängerkreise mit Filtern für Rundschreiben.', 'label' => 'Verteiler', 'route' => 'mailings.segments.index', 'match' => 'mailings.segments.*', 'can' => 'mail_segments.manage'],
                        ['description' => 'Vorlagen für Rundschreiben und für Mitteilungen an Teamende.', 'label' => 'Mailvorlagen', 'route' => 'mailings.templates.index', 'match' => 'mailings.templates.*', 'can' => 'mail_templates.manage'],
                        ['description' => 'Fehlerquote, Sperren und Abmeldungen der Rundschreiben, Prüfung der Absenderdomain.', 'label' => 'Zustellqualität', 'route' => 'mailings.quality.index', 'match' => 'mailings.quality.*', 'can' => 'mail_templates.manage'],
                    ]],
                ],
            ],
            PortalAreas::Bildungsreferenten->value => [
                'home' => 'education.overview',
                'roles' => [RoleKey::EducationCoordination],
                'pages' => [
                    ['label' => 'Übersicht', 'route' => 'education.overview', 'match' => 'education.*', 'can' => 'education.view'],
                ],
            ],
            PortalAreas::Admins->value => [
                'home' => 'admins.home',
                'roles' => [RoleKey::Administration],
                'pages' => [
                    ['label' => 'Übersicht', 'route' => 'admins.home', 'match' => 'admins.home'],
                    ['description' => 'Das Protokoll sicherheitsrelevanter Vorgänge.', 'label' => 'Protokoll', 'route' => 'admin.audit.index', 'match' => 'admin.audit.*', 'can' => 'audit.view'],
                    ['label' => 'System', 'group' => true, 'route' => 'system.index', 'children' => [
                        ['description' => 'Zustand des Portals: Prüfungen, Versionen, Planer.', 'label' => 'Zustand', 'route' => 'system.index', 'match' => 'system.index', 'can' => 'system.manage'],
                        ['description' => 'Aufgaben ausführen: Cache leeren, Migrationen, geplante Aufgaben.', 'label' => 'Aufgaben', 'route' => 'system.tasks', 'match' => 'system.tasks*', 'can' => 'system.manage'],
                        ['description' => 'Fehler und Warnungen der Anwendung aus der Protokolldatei.', 'label' => 'Fehlerprotokoll', 'route' => 'system.logs', 'match' => 'system.logs', 'can' => 'system.manage'],
                        ['description' => 'Fehlgeschlagene Aufträge erneut versuchen oder verwerfen.', 'label' => 'Warteschlange', 'route' => 'system.queue', 'match' => 'system.queue*', 'can' => 'system.manage'],
                    ]],
                    ['label' => 'Web Controll', 'group' => true, 'route' => 'web-control.headers.index', 'children' => [
                        ['description' => 'Die Menüs im Kopfbereich je Bereich: Einträge, Reihenfolge, Ebenen und Ziele.', 'label' => 'Headers', 'route' => 'web-control.headers.index', 'match' => 'web-control.headers.*', 'can' => 'web.manage'],
                        ['description' => 'Bereiche sperren und externe Anbindungen pflegen.', 'label' => 'Bereiche', 'route' => 'web-control.areas.index', 'match' => 'web-control.areas.*', 'can' => 'web.manage'],
                        ['description' => 'Die Spalten und Links im Fußbereich.', 'label' => 'Footer', 'route' => 'web-control.footer.edit', 'match' => 'web-control.footer.*', 'can' => 'web.manage'],
                        ['description' => 'Wartungsmodus, Anmeldesperren für Rollen, Betriebswerte und Testmail.', 'label' => 'Einstellungen', 'route' => 'web-control.settings', 'match' => 'web-control.settings*', 'can' => 'web.manage'],
                    ]],
                    ['description' => 'Nextcloud, Moodle und andere Systeme, die sich über das Portal anmelden.', 'label' => 'Anbindungen', 'route' => 'admin.oauth.index', 'match' => 'admin.oauth.*', 'can' => 'oauth.manage'],
                    ['description' => 'Komponenten und Muster des Designsystems.', 'label' => 'Design-Bibliothek', 'route' => 'design-library.index', 'match' => 'design-library.*', 'can' => 'design.view'],
                ],
            ],
            PortalAreas::Aufgaben->value => [
                'home' => 'tasks.index',
                'routes' => ['tasks.projects.*', 'tasks.show', 'tasks.update', 'tasks.store', 'tasks.bulk', 'tasks.move', 'tasks.destroy', 'tasks.comments.*', 'tasks.templates.*', 'tasks.attachments.*', 'tasks.subtasks.*'],
                'roles' => [RoleKey::BoardMember, RoleKey::Administration, RoleKey::AdministrationStaff, RoleKey::Coordination, RoleKey::EducationCoordination, RoleKey::ManagingDirector, RoleKey::Treasury, RoleKey::Employee],
                'pages' => [
                    ['description' => 'Projekte mit Kanban-Tafel und Liste.', 'label' => 'Projekte', 'route' => 'tasks.index', 'match' => 'tasks.index', 'can' => 'tasks.use'],
                    ['description' => 'Alle Aufgaben, die dir zugewiesen sind.', 'label' => 'Meine Aufgaben', 'route' => 'tasks.mine', 'match' => 'tasks.mine', 'can' => 'tasks.use'],
                ],
            ],
        ];
    }

    /**
     * Bereiche für Zeile 1 in fester Reihenfolge (Start und Konto stehen nicht in der Leiste: Logo und Avatar-Menü).
     *
     * @return list<PortalAreas>
     */
    public static function visibleAreas(User $user): array
    {
        $held = Capabilities::activeRoleKeys($user);

        $locks = app(WebLocks::class);

        return array_values(array_filter(
            PortalAreas::withGroupMark(),
            fn (PortalAreas $area): bool => self::roleAllows($area, $held) && ! $locks->hidesArea($area, $user) && self::pages($area, $user) !== [],
        ));
    }

    /**
     * Menüpunkte eines Bereichs, die der Nutzer sehen darf (ohne Nutzer: nur Seiten ohne Berechtigung, also die öffentlichen).
     * Die Menüs kommen aus der Datenbank (Web Controll → Headers). safe = true (Fehlerseiten) liest weder Datenbank noch Sperren
     * und nimmt den Katalog als Menü.
     *
     * @return list<array{label: string, href: string, current: bool, children: list<array<string, mixed>>}>
     */
    public static function pages(PortalAreas $area, ?User $user, ?string $routeName = null, bool $safe = false): array
    {
        $tree = $safe ? self::catalog()[$area->value]['pages'] : app(WebMenu::class)->tree($area->value);

        return self::visiblePages($tree, $user, $routeName, $safe);
    }

    /**
     * Die Berechtigung und das Routenmuster einer Seite aus dem Katalog (erster Eintrag mit Routenmuster); null, wenn die Seite
     * nicht (mehr) im Katalog steht.
     *
     * @return array{match: string, can: ?string, unless: ?string}|null
     */
    public static function routeDefinition(string $route): ?array
    {
        $fallback = null;

        foreach (self::pagesFlat() as $page) {
            if ($page['route'] !== $route) {
                continue;
            }

            $entry = ['match' => $page['match'] ?? $route, 'can' => $page['can'], 'unless' => $page['unless']];

            if ($page['match'] !== null) {
                return $entry;
            }

            $fallback ??= $entry;
        }

        return $fallback;
    }

    /**
     * Alle Seiten des Katalogs als Liste (ohne Sammelpunkte), je mit Bereichsbezeichnung. Die Liste wird je Anfrage einmal gebildet.
     *
     * @return list<array{label: string, route: string, fragment: ?string, match: ?string, can: ?string, unless: ?string, area: string}>
     */
    public static function pagesFlat(): array
    {
        if (self::$flat === null) {
            self::$flat = [];

            foreach (self::catalog() as $area => $definition) {
                self::flatten($definition['pages'], PortalAreas::from($area)->label(), self::$flat);
            }
        }

        return self::$flat;
    }

    /** @var list<array<string, mixed>>|null */
    private static ?array $flat = null;

    /**
     * @param  list<array<string, mixed>>  $pages
     * @param  list<array<string, mixed>>  $list
     */
    private static function flatten(array $pages, string $area, array &$list): void
    {
        foreach ($pages as $page) {
            if (empty($page['group']) && isset($page['route'])) {
                $list[] = [
                    'label' => $page['label'],
                    'route' => $page['route'],
                    'fragment' => $page['fragment'] ?? null,
                    'match' => $page['match'] ?? null,
                    'can' => $page['can'] ?? null,
                    'unless' => $page['unless'] ?? null,
                    'area' => $area,
                ];
            }

            if (! empty($page['children'])) {
                self::flatten($page['children'], $area, $list);
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $pages
     * @return list<array{label: string, href: string, current: bool, children: list<array<string, mixed>>}>
     */
    private static function visiblePages(array $pages, ?User $user, ?string $routeName, bool $safe = false): array
    {
        $visible = [];
        $locks = $safe ? null : app(WebLocks::class);

        foreach ($pages as $page) {
            $children = self::visiblePages($page['children'] ?? [], $user, $routeName, $safe);
            $group = (bool) ($page['group'] ?? false);

            // Gesperrte Seiten (Web Controll) erscheinen für alle außer der Administration nicht
            if (! $group && isset($page['match']) && $locks?->hidesPage($page['match'], $user)) {
                continue;
            }

            // Eine Gruppe ist nur ein Sammelpunkt im Menü: sie erscheint, wenn der Nutzer mindestens eine Seite darin sehen darf, und führt zur ersten davon.
            if ($group) {
                if ($children === []) {
                    continue;
                }
            } elseif (isset($page['can']) && ($user === null || ! $user->can($page['can']))) {
                continue;
            }

            // „unless“: Seite entfällt für Nutzer mit dieser Berechtigung (z. B. kein Profil für Schulkonten)
            if (isset($page['unless']) && $user !== null && $user->can($page['unless'])) {
                continue;
            }

            $current = ! $group && $routeName !== null && isset($page['match']) && Str::is($page['match'], $routeName);

            $visible[] = [
                'label' => $page['label'],
                'description' => $page['description'] ?? null,
                'href' => match (true) {
                    $group => $children[0]['href'],
                    isset($page['url']) => $page['url'],
                    default => route($page['route']).(isset($page['fragment']) ? '#'.$page['fragment'] : ''),
                },
                'current' => $current,
                'active' => $current || array_filter($children, fn (array $child): bool => $child['active']) !== [],
                'group' => $group,
                'children' => $children,
            ];
        }

        return $visible;
    }

    /** Startseite eines Bereichs: erreichbar über den Bereichstitel im Kopfbereich und als erste Brotkrume. */
    public static function home(PortalAreas $area, ?User $user = null): string
    {
        return route(self::catalog()[$area->value]['home']);
    }

    /** Darf der Nutzer den Bereich betreten (Rolle des Bereichs oder Vorstand)? Für die Übersichtsseiten der Bereiche. */
    public static function canEnter(PortalAreas $area, ?User $user): bool
    {
        return $user !== null && self::roleAllows($area, Capabilities::activeRoleKeys($user));
    }

    /**
     * Brotkrumen mit der Startseite des Bereichs als erstem Eintrag. Die Seiten liefern ihre Krumen wie bisher (Start, Bereich, …); hier werden
     * „Start“, der Bereichsname und „Verwaltung“ am Anfang durch die Startseite des Bereichs ersetzt. Seiten ohne Bereich bleiben unverändert.
     *
     * @param  list<array{label: string, href?: ?string}>  $items
     * @return list<array{label: string, href?: ?string}>
     */
    public static function breadcrumb(array $items, ?string $routeName): array
    {
        $area = self::areaForRoute($routeName);

        if ($area === null || $items === []) {
            return $items;
        }

        $catalog = self::catalog()[$area->value];
        $first = ['label' => $area->label(), 'href' => route($catalog['home'])];

        if ($routeName === $catalog['home']) {
            return [['label' => $area->label()]];
        }

        if (($items[0]['label'] ?? null) === 'Start') {
            array_shift($items);
        }

        if (in_array($items[0]['label'] ?? null, [$area->label(), 'Verwaltung'], true)) {
            array_shift($items);
        }

        return [$first, ...array_values($items)];
    }

    /** Zu welchem Bereich gehört eine Seite (Routenname)? Null für Seiten ohne Bereich (Anmeldung, Fehlerseiten). */
    public static function areaForRoute(?string $routeName): ?PortalAreas
    {
        if ($routeName === null) {
            return null;
        }

        foreach (self::catalog() as $key => $definition) {
            foreach (self::patterns($definition) as $pattern) {
                if (Str::is($pattern, $routeName)) {
                    return PortalAreas::from($key);
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return list<string> alle Routenmuster eines Bereichs (auch die der Untermenüs)
     */
    public static function patterns(array $definition): array
    {
        $patterns = $definition['routes'] ?? [];

        $collect = function (array $pages) use (&$patterns, &$collect): void {
            foreach ($pages as $page) {
                if (isset($page['match'])) {
                    $patterns[] = $page['match'];
                }

                $collect($page['children'] ?? []);
            }
        };

        $collect($definition['pages']);

        return $patterns;
    }

    /** @param  list<string>  $held */
    private static function roleAllows(PortalAreas $area, array $held): bool
    {
        $allowed = array_map(fn (RoleKey $role): string => $role->value, self::catalog()[$area->value]['roles']);
        $allowed[] = RoleKey::BoardMember->value;

        return array_intersect($allowed, $held) !== [];
    }
}
