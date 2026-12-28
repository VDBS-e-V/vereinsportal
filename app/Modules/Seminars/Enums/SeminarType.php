<?php

namespace App\Modules\Seminars\Enums;

/** Art eines Seminars (SV-Tage, SV-Coaching, SV-Wahl, Begleitung GSV-Sitzungen). */
enum SeminarType: string
{
    case SvDays = 'sv_days';
    case Coaching = 'coaching';
    case Election = 'election';
    case GsvSupport = 'gsv_support';

    public function label(): string
    {
        return match ($this) {
            self::SvDays => 'SV-Tage',
            self::Coaching => 'SV-Coaching',
            self::Election => 'SV-Wahl',
            self::GsvSupport => 'Begleitung GSV-Sitzungen',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
