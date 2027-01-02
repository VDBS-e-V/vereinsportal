<?php

namespace App\Modules\Sso\Support;

use App\Modules\AccessGovernance\Enums\RoleKey;
use Illuminate\Support\Str;

/** Die Daten, die an ein angebundenes System gehen, in lesbarer Form (Bezeichnung, Wert, Erklärung) für die Zustimmungsseite. */
final class ConsentData
{
    /**
     * @param  array<string, mixed>  $claims  Angaben laut OidcClaims::forUser
     * @return list<array{label: string, value: string, note: ?string}>
     */
    public static function rows(array $claims): array
    {
        $rows = [];

        $add = function (string $label, string $value, ?string $note = null) use (&$rows): void {
            $rows[] = ['label' => $label, 'value' => $value, 'note' => $note];
        };

        if (isset($claims['sub'])) {
            $add('Kennung (Pseudonym)', (string) $claims['sub'], 'Eine zufällige Kennung deines Kontos, nur für Anmeldungen über das Portal. Sie enthält weder deinen Namen noch deine E-Mail-Adresse. Sie dient dem Dienst als Benutzername.');
        }

        foreach (['name' => 'Name', 'given_name' => 'Vorname', 'family_name' => 'Nachname'] as $key => $label) {
            if (isset($claims[$key]) && $claims[$key] !== '') {
                $add($label, (string) $claims[$key]);
            }
        }

        if (isset($claims['email'])) {
            $add('E-Mail-Adresse', (string) $claims['email']);
            $add('E-Mail-Adresse bestätigt', ($claims['email_verified'] ?? false) ? 'ja' : 'nein');
        }

        if (isset($claims['roles'])) {
            $labels = collect((array) $claims['roles'])->map(fn ($role): string => RoleKey::tryFrom((string) $role)?->label() ?? (string) $role);
            $add('Rollen im Verein', $labels->isEmpty() ? 'keine' : $labels->implode(', '));
        }

        if (isset($claims['groups'])) {
            $add('Gruppen im Verein', empty($claims['groups']) ? 'keine' : implode(', ', (array) $claims['groups']), 'Gruppen wie „vdbs-teamende“ ordnet der Dienst deinem Konto zu, zum Beispiel für gemeinsame Ordner oder Kurse.');
        }

        if (isset($claims['headline'])) {
            $add('Funktion', (string) $claims['headline']);
        }

        if (isset($claims['bio'])) {
            $add('Kurzvorstellung', Str::limit(trim(strip_tags((string) $claims['bio'])), 160), 'Aus deinem Profil, soweit du sie für angemeldete Personen freigegeben haben.');
        }

        if (isset($claims['picture'])) {
            $add('Profilbild', 'über eine kurzzeitig gültige Adresse abrufbar', 'Nur, wenn du das Foto in deinem Profil für angemeldete Personen freigegeben haben.');
        }

        if (isset($claims['preferred_username'])) {
            $add('Benutzerkennung', (string) $claims['preferred_username']);
        }

        if (isset($claims['qualifications'])) {
            $names = collect((array) $claims['qualifications'])->map(fn ($qualification): string => (string) data_get($qualification, 'name'))->filter()->implode(', ');
            $add('Qualifikationen', $names !== '' ? $names : 'keine', 'Die Namen und stabilen Kennungen deiner aktiven Qualifikationen.');
        }

        return $rows;
    }
}
