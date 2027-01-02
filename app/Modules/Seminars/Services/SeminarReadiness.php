<?php

namespace App\Modules\Seminars\Services;

use App\Modules\Seminars\Models\Seminar;

/** Prüfliste, ob ein Seminar an das Team ausgeschrieben werden kann (Schritte 2 bis 4 des Ablaufs). */
final class SeminarReadiness
{
    /** @return list<array{label: string, ok: bool}> */
    public function checks(Seminar $seminar): array
    {
        $seminar->loadMissing(['sessions']);

        return [
            ['label' => 'Schulvertrag für dieses Seminar bestätigt', 'ok' => $seminar->contract_confirmed_at !== null],
            ['label' => 'mindestens ein Termin mit Ort', 'ok' => $seminar->sessions->contains(fn ($session): bool => filled($session->placeName()) || filled($seminar->location_notes))],
            ['label' => 'erwartete Teilnehmende und Klassenstufe', 'ok' => filled($seminar->expected_participants) && filled($seminar->grade_level)],
            ['label' => 'Honorar je Person eingetragen', 'ok' => $seminar->honorarium_cents !== null],
            ['label' => 'Bedarf und Stichtag gesetzt', 'ok' => (int) $seminar->team_needed > 0 && $seminar->application_deadline !== null],
        ];
    }

    public function ready(Seminar $seminar): bool
    {
        return collect($this->checks($seminar))->every(fn (array $check): bool => $check['ok']);
    }
}
