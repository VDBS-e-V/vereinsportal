<?php

namespace App\Modules\Seminars\Console;

use App\Modules\Seminars\Enums\ApplicationStatus;
use App\Modules\Seminars\Enums\SeminarStatus;
use App\Modules\Seminars\Mail\SeminarReportReminderMail;
use App\Modules\Seminars\Models\Seminar;
use App\Modules\Seminars\Models\SeminarApplication;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/** Erinnert die Seminarleitung einen Tag nach dem letzten Termin, sofern der Bericht fehlt. Je Seminar nur einmal. */
class RemindReport extends Command
{
    protected $signature = 'seminars:remind-report {--dry-run : Nur zählen, nichts senden}';

    protected $description = 'Erinnert die Seminarleitung an den fehlenden Seminarbericht.';

    public function handle(): int
    {
        $sent = 0;

        $seminars = Seminar::query()
            ->whereIn('status', [SeminarStatus::Confirmed->value, SeminarStatus::Done->value])
            ->whereNull('report_reminded_at')
            ->whereHas('sessions')
            ->get();

        foreach ($seminars as $seminar) {
            $lastEnd = $seminar->sessions()->max('ends_at');

            if ($lastEnd === null || now()->lt(Carbon::parse($lastEnd)->addDay())) {
                continue;
            }

            if ($seminar->report?->submitted_at !== null) {
                continue;
            }

            $leads = SeminarApplication::query()->where('seminar_id', $seminar->id)
                ->where('status', ApplicationStatus::Confirmed->value)->where('is_lead', true)->with('user')->get();

            if ($leads->isEmpty()) {
                continue;
            }

            if (! $this->option('dry-run')) {
                foreach ($leads as $lead) {
                    if ($lead->user !== null) {
                        Mail::to($lead->user->email)->send(new SeminarReportReminderMail($seminar, route('seminar-applications.report', $seminar)));
                    }
                }

                $seminar->forceFill(['report_reminded_at' => now()])->save();
            }

            $sent++;
        }

        $this->info(($this->option('dry-run') ? 'Würde ' : '').$sent.' Erinnerung(en) senden.');

        return self::SUCCESS;
    }
}
