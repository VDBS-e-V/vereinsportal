<?php

namespace App\Modules\Seminars\Console;

use App\Modules\Seminars\Enums\SeminarStatus;
use App\Modules\Seminars\Models\Seminar;
use App\Modules\Seminars\Services\SeminarAdministration;
use Illuminate\Console\Command;

/** Setzt bestätigte Seminare auf „Durchgeführt“, sobald der letzte Termin vorbei ist (Schritt 10 des Ablaufs). */
class CompleteFinishedSeminars extends Command
{
    protected $signature = 'seminars:complete-finished {--dry-run : Nur zählen, nichts ändern}';

    protected $description = 'Setzt bestätigte Seminare nach dem letzten Termin automatisch auf „Durchgeführt“.';

    public function handle(SeminarAdministration $seminars): int
    {
        $finished = Seminar::query()
            ->where('status', SeminarStatus::Confirmed->value)
            ->whereHas('sessions')
            ->get()
            ->filter(fn (Seminar $seminar): bool => $seminar->sessions()->max('ends_at') !== null && $seminar->sessions()->max('ends_at') < now());

        $count = 0;

        foreach ($finished as $seminar) {
            $by = $seminar->coordinator ?? $seminar->createdBy;

            if ($by === null) {
                $this->warn("Seminar {$seminar->number} hat keine verantwortliche Person und bleibt unverändert.");

                continue;
            }

            if (! $this->option('dry-run')) {
                $seminars->changeStatus($seminar, SeminarStatus::Done, $by, 'Automatisch nach dem letzten Termin.');
            }

            $count++;
        }

        $this->info(($this->option('dry-run') ? 'Würde ' : '').$count.' Seminar(e) auf „Durchgeführt“ setzen.');

        return self::SUCCESS;
    }
}
