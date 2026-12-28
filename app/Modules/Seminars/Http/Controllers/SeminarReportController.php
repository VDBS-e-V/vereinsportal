<?php

namespace App\Modules\Seminars\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Models\User;
use App\Modules\Seminars\Enums\ApplicationStatus;
use App\Modules\Seminars\Models\Seminar;
use App\Modules\Seminars\Models\SeminarApplication;
use App\Modules\Seminars\Models\SeminarReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Seminarbericht: die Seminarleitung trägt ihn nach dem letzten Termin ein, die Koordination darf nachbearbeiten. */
class SeminarReportController extends Controller
{
    public function show(Request $request, Seminar $seminar): View
    {
        $this->authorizeReport($request, $seminar);

        return view('seminars.report', [
            'seminar' => $seminar->load('sessions'),
            'report' => $seminar->report,
        ]);
    }

    public function save(Request $request, Seminar $seminar): RedirectResponse
    {
        $this->authorizeReport($request, $seminar);

        $data = $request->validate([
            'course' => ['nullable', 'string', 'max:5000'],
            'participants_actual' => ['nullable', 'integer', 'min:0', 'max:20000'],
            'incidents' => ['nullable', 'string', 'max:5000'],
            'recommendations' => ['nullable', 'string', 'max:5000'],
            'submit' => ['nullable', 'boolean'],
        ]);

        $report = SeminarReport::query()->firstOrNew(['seminar_id' => $seminar->id]);
        $report->fill([
            'author_user_id' => $request->user()->id,
            'course' => filled($data['course'] ?? null) ? trim($data['course']) : null,
            'participants_actual' => $data['participants_actual'] ?? null,
            'incidents' => filled($data['incidents'] ?? null) ? trim($data['incidents']) : null,
            'recommendations' => filled($data['recommendations'] ?? null) ? trim($data['recommendations']) : null,
        ]);

        if ($request->boolean('submit')) {
            $report->submitted_at = now();
        }

        $report->save();

        return redirect()->route('seminar-applications.report', $seminar)->with('success', $request->boolean('submit') ? 'Der Bericht ist eingereicht.' : 'Der Bericht ist gespeichert.');
    }

    /** Berechtigt sind die bestätigte Seminarleitung dieses Seminars und die Koordination. */
    private function authorizeReport(Request $request, Seminar $seminar): void
    {
        if (Gate::allows('seminars.manage')) {
            return;
        }

        $lead = SeminarApplication::query()->where('seminar_id', $seminar->id)
            ->where('user_id', $this->user($request)->id)
            ->where('status', ApplicationStatus::Confirmed->value)
            ->where('is_lead', true)
            ->exists();

        abort_unless($lead, 403);
    }

    private function user(Request $request): User
    {
        return $request->user();
    }
}
