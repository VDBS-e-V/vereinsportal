# Anbindungen (Paket F, Teil 1)

Das Portal ist die einzige Anmeldung. Nextcloud, Moodle und weitere Systeme melden Nutzende über das Portal an (OpenID Connect, Authorization Code mit PKCE auf Laravel Passport).

## Teil 1: Verwaltung
- **Admins › Anbindungen** (Recht `oauth.manage`, nur Administration).
- **Anmeldeschlüssel:** `portal:update` erzeugt sie, wenn sie fehlen (`sso:ensure-keys`). Auf der Seite: Zustand, Fingerabdruck, Erneuern mit Passwort. Der private Schlüssel wird nie angezeigt und gehört in die Sicherung (`storage/oauth-private.key`, `storage/oauth-public.key`).
- **Anbindung anlegen:** Name, Umleitungsadressen (nur `https://`, ohne `#` und Platzhalter, höchstens 10; `http://localhost` nur lokal), erlaubte Rollen (Mehrfachauswahl), vertraulich ja/nein, Zustimmungsseite ja/nein. Client-ID und Geheimnis erscheinen **einmalig**; gespeichert wird nur der Hash.
- **Pflege:** Bearbeiten, Geheimnis erneuern (Passwort), Sperren (widerruft alle Tokens), Löschen (Passwort).
- Jedes Konto trägt eine stabile, nicht erratbare Kennung `users.public_uuid` (wird später als `sub` weitergegeben).

## Teil 2: Anmeldung (OpenID Connect)
- **Discovery:** `/.well-known/openid-configuration`; **Schlüssel:** `/oauth/jwks`; **Anmelden:** `/oauth/authorize`; **Token:** `/oauth/token`; **Benutzerangaben:** `/oauth/userinfo`; **Abmelden:** `/oauth/logout`.
- Ablauf: Authorization Code mit PKCE (S256), RS256-signiertes ID-Token. Kein Password-Grant, kein Implicit.
- **`nonce` und `auth_time`:** Der `nonce` aus der Anmeldeanfrage wird dem tatsächlich ausgestellten Autorisierungscode zugeordnet, nicht nur dem Paar (Client, Nutzer) - das verhindert eine Vermischung bei zwei parallelen Anmeldeversuchen (z. B. zwei Browser-Tabs) desselben Kontos am selben System. `auth_time` hält den Zeitpunkt der ursprünglichen Anmeldung fest und bleibt beim Erneuern über den Refresh-Token erhalten, statt bei jeder Token-Ausstellung auf „jetzt“ zu springen.
- **Scopes:** `openid`, `profile` (Name), `email` (Adresse, bestätigt ja/nein), `roles` (Rollenschlüssel), `groups` (Gruppen), `qualifications` (aktive Qualifikationen des Kontos, siehe Doc 82), `qualifications.catalog.read` (kein Nutzer-Claim, sondern Zugriff auf `GET /api/v1/qualifications`: der gesamte Qualifikationskatalog, unabhängig vom angemeldeten Konto – zusätzlich nur mit aktueller Verwaltungsrolle `administration`/`coordination`/`education_coordination`). Nie dabei: Anschrift, Geburtsdatum, Telefon.
- **Kennung (`sub`):** `users.public_uuid`, nicht die Datenbank-ID.
- **Gruppen:** `vdbs-administration`, `vdbs-vorstand`, `vdbs-geschaeftsstelle`, `vdbs-koordination`, `vdbs-bildungsreferenten`, `vdbs-teamende`, `vdbs-mitglieder`, `vdbs-schulen`.
- **Rollenprüfung:** Vor der Anmeldung prüft das Portal, ob das Konto aktiv ist und eine der erlaubten Rollen der Anbindung hat; sonst Seite „Für diese Anwendung nicht freigegeben“ (403).
- **Erneute Prüfung bei jedem Abruf:** Dieselbe Prüfung (aktives Konto, eine der aktuell erlaubten Rollen der Anbindung) läuft nicht nur beim Anmelden, sondern bei jedem Aufruf von `/oauth/userinfo` sowie bei jeder Tokenausstellung über `/oauth/token`. Ein Rollenentzug, eine Kontosperrung oder eine nachträglich verengte Rollenauswahl der Anbindung wirkt damit beim nächsten Abruf, nicht erst beim Ablauf des Tokens. Eine Tokenerneuerung über das Refresh-Token stellt in diesem Fall kein nutzbares Zugriffstoken aus (es wird sofort widerrufen) - sie kann ein entzogenes Recht also nicht wiederbeleben. Dies prüft weiterhin nur die Portal-Rolle und den Kontostatus zum Zeitpunkt des Abrufs, nicht die zentrale Websitzung (`session_version`); eine beendete Portalsitzung (z. B. „andere Sitzungen beenden“) wirkt sich erst beim Ablauf des bestehenden OAuth-Tokens aus.
- **Zustimmungsseite:** Pro Anbindung abschaltbar (für Systeme des Vereins).
- **Abmeldung (global):** `/oauth/logout` (GET, `end_session_endpoint` laut Discovery) beendet die Portalsitzung, widerruft **alle** Tokens des Kontos bei **allen** Anbindungen und leitet nur auf Adressen weiter, deren Herkunft zu einer eingetragenen Umleitungsadresse passt. Unverändert, weiterhin die richtige Wahl für ein vollständiges „Überall abmelden“.
- **Abmeldung (zentral, selektiv, VP-03):** `/konto/anwendungen/abmelden?client_id=…[&post_logout_redirect_uri=…]` (GET zeigt die Auswahl, erfordert eine Portal-Anmeldung; POST mit CSRF-Schutz des Web-Guards führt sie aus). Eine anbindende Anwendung (z. B. MethodenMatrix) leitet die Browser-Sitzung mit ihrer eigenen Client-Kennung hierher. Die auslösende Anwendung wird immer abgemeldet; weitere verbundene Anwendungen und die Portal-Websitzung selbst sind einzeln zuwählbar (Standard: nur die auslösende Anwendung, Portal bleibt angemeldet). Widerrufen werden ausschließlich Tokens der tatsächlich ausgewählten Anwendungen dieses Kontos – nie fremde Konten, nie unausgewählte Anwendungen. Umfang je Anwendung ist ausdrücklich **alle Geräte dieser Anwendung** (keine Unterscheidung einzelner Sitzungen je Gerät – es gibt keine gerätebezogene Kennung je Token). Der Tokenwiderruf wirkt spätestens beim nächsten geprüften Zugriff der Anwendung (Userinfo, geschützte Schnittstelle); ob eine angebundene Anwendung zusätzlich einen serverseitigen Back-Channel-Logout braucht, um sofort zu reagieren, ist je Anwendung zu klären und zu testen – das Portal behauptet hier keine pauschale, sofortige Wirkung bei der Gegenstelle selbst.
- Gesperrte Anbindungen, nicht (mehr) zugelassene Rollen und nicht aktive Konten bekommen von `/oauth/userinfo` ein 401.
- **Ratenbegrenzung von `/oauth/userinfo`:** benannter Limiter `oidc-userinfo` statt eines pauschalen Kontingents je Konto - getrennte Kontingente je (Anbindung, Konto) (120/Minute), je Anbindung über alle Konten (2000/Minute, fängt eine fehlerhafte Anbindung ab) und, ohne gültigen Bearer-Token, je IP-Adresse (60/Minute). Der Limiter läuft vor der Token-Prüfung, sodass auch Anfragen mit fehlendem oder ungültigem Token begrenzt werden. Die Zahlen sind eine konservative Schätzung; ein Lasttest auf der Zielumgebung (STRATO) steht noch aus.

## Teil 3: Konto, Aufräumen, Einrichtung
- **Konto › Verbundene Anwendungen:** Jedes Konto sieht die Systeme, bei denen es angemeldet ist, und kann die Freigabe widerrufen (protokolliert im Protokoll als „Anwendung abgemeldet“); von dort auch über die zentrale selektive Abmeldung mehrere Anwendungen auf einmal.
- **Zustimmungsseite:** Sie nennt in einfacher Sprache, was das System sehen möchte (Name, E-Mail, Rolle, Gruppen).
- **Aufräumen:** `passport:purge` läuft täglich im Planer und entfernt abgelaufene und widerrufene Tokens.

## Einrichtung

### Vorab im Portal
1. Admins › Anbindungen: Schlüssel prüfen (sonst „Schlüssel erzeugen“).
2. „Neue Anbindung“: Name (z. B. Nextcloud), Umleitungsadresse (siehe unten), erlaubte Rollen, vertraulich ja. Client-ID und Geheimnis notieren (das Geheimnis ist nur einmal sichtbar).
3. Die Adresse der Discovery lautet `https://<Ihr-Portal>/.well-known/openid-configuration`.

### Nextcloud (App „OpenID Connect user backend“, `user_oidc`)
1. App installieren und aktivieren.
2. Anbieter anlegen: Bezeichner „Vereinsportal“, Client-ID und Geheimnis aus dem Portal, Discovery-Adresse wie oben.
3. Umleitungsadresse im Portal: `https://<Ihre-Nextcloud>/apps/user_oidc/code`.
4. Zuordnung: Nutzer-ID = `sub`, Anzeigename = `name`, E-Mail = `email`, Gruppen = `groups`. „Automatisch anlegen“ einschalten.
5. Scopes: `openid profile email roles groups`.
6. Gruppenordner (App „Team folders“): Den Gruppen `vdbs-koordination`, `vdbs-vorstand` usw. ordnen Sie Ordner mit eigenen Rechten zu.

### Moodle (OAuth 2 Service, Typ „OpenID Connect“)
1. Website-Administration › Server › OAuth 2 Services › „OpenID Connect“ anlegen: Basis-URL = Adresse des Portals, Client-ID und Geheimnis.
2. Umleitungsadresse im Portal: `https://<Ihr-Moodle>/admin/oauth2callback.php`.
3. Scopes `openid profile email`. Moodle nutzt nur die Anmeldung; Kurse werden nicht aus Rollen abgeleitet.
4. Plugin „OAuth 2“ als Authentifizierung aktivieren.

### Weitere Systeme (Prüfliste)
Discovery-Adresse, Client-ID und Geheimnis, genau eine eingetragene Umleitungsadresse, Scopes, PKCE (S256) wenn unterstützt.

### Wenn es nicht klappt
- **„Für diese Anwendung nicht freigegeben“:** Das Konto hat keine der erlaubten Rollen (Anbindung bearbeiten) oder ist nicht aktiv.
- **Umleitung abgelehnt:** Die Adresse muss genau mit der eingetragenen übereinstimmen (https, ohne Platzhalter).
- **Anmeldung nach Zeit ungültig:** Die Uhren der Server müssen stimmen (Toleranz 60 Sekunden).
- **Nach „Schlüssel erneuern“** melden sich alle einmal neu an.

### Erweiterte Profilangaben

Der optionale Scope `portal_profile` liefert `headline`, `bio` und `picture`, soweit die Person diese Angaben für angemeldete Portalnutzer freigegeben hat. Profilbilder werden über eine zehn Minuten gültige signierte URL ausgeliefert; Kontostatus und Sichtbarkeit werden beim Abruf erneut geprüft. Die Qualifikations-Scopes bleiben unverändert.

### Transparenz der Zustimmung

Die Zustimmungsseite zeigt die beantragten Scopes und eine Vorschau der aktuell verfügbaren Claims, einschließlich Qualifikationen und freigegebener Profilangaben. Der Katalogzugriff wird separat erklärt. Die Vorschau enthält keine signierten Profilbild-URLs. Freigaben können im Konto widerrufen werden; externe Kopien bereits übermittelter Daten werden dadurch nicht automatisch gelöscht.

### Externe Abmeldung

Optional kann je Anbindung eine externe Abmelde-Adresse hinterlegt werden. Schema, Host und Port müssen einer registrierten Umleitungsadresse entsprechen. Bei der selektiven Abmeldung widerruft das Portal zuerst die ausgewählten Tokens und lädt die registrierten Abmelde-Adressen im Browser. Ob die externe Sitzung tatsächlich endet, hängt vom jeweiligen Dienst und dessen Cookie-/Frame-Regeln ab. Die Zustimmung bleibt erhalten. Der bestehende OIDC-End-Session-Endpunkt wird dadurch nicht geändert.
