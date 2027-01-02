<?php

namespace App\Modules\WebControl\Support;

use App\Modules\Access\Models\User;
use App\Modules\Audit\Enums\AuditEvent;
use App\Modules\Audit\Support\AuditLog;

/** Protokolliert Änderungen an Web Controll (Bereich, Aktion und Eintrag; keine Adressen oder Texte). */
final class WebAudit
{
    public static function changed(?User $actor, string $bereich, string $aktion, ?string $eintrag = null): void
    {
        AuditLog::record(AuditEvent::WebContentChanged, $actor, null, array_filter([
            'bereich' => $bereich,
            'aktion' => $aktion,
            'eintrag' => $eintrag,
        ]));
    }
}
