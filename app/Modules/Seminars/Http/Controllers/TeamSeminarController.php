<?php

namespace App\Modules\Seminars\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Models\User;
use App\Modules\Seminars\Enums\ApplicationStatus;
use App\Modules\Seminars\Models\Seminar;
use App\Modules\Seminars\Models\SeminarApplication;
use App\Modules\Seminars\Models\SeminarDocument;
use App\Modules\Seminars\Models\TeamProfile;
use App\Modules\Seminars\Services\TeamApplications;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Seminare für Teamende (Bereich Teamende, Berechtigung seminars.apply): offene Seminare, Bewerbung, eigene Seminare, Kalender. */
class TeamSeminarController extends Controller
{
    public function __construct(private readonly TeamApplications $team) {}

    public function index(Request $request): View
    {
        $user = $this->actor($request);

        $mine = SeminarApplication::query()->where('user_id', $user->id)->with(['seminar.partner', 'seminar.sessions'])->latest('updated_at')->get()
            ->filter(fn (SeminarApplication $application): bool => $application->seminar !== null);
        $applied = $mine->keyBy('seminar_id');

        $open = $this->team->open()->map(function (Seminar $seminar) use ($user, $applied): array {
            $application = $applied->get($seminar->id);

            return [
                'seminar' => $seminar,
                'application' => $application,
                'canApply' => $application === null || $application->status === ApplicationStatus::Withdrawn,
                'conflicts' => $this->team->conflicts($user, $seminar),
                'honorarium' => $seminar->honorarium_cents,
            ];
        });

        return view('seminars.team-index', [
            'open' => $open,
            'mine' => $mine->reject(fn (SeminarApplication $application): bool => $application->status === ApplicationStatus::Withdrawn)->values(),
            'profileEmpty' => (TeamProfile::query()->where('user_id', $user->id)->first()?->isEmpty() ?? true),
            'hasConfirmed' => $mine->contains(fn (SeminarApplication $application): bool => $application->status === ApplicationStatus::Confirmed),
        ]);
    }

    public function apply(Request $request, Seminar $seminar): RedirectResponse
    {
        $data = $request->validate(
            ['note' => ['nullable', 'string', 'max:300'], 'wants_lead' => ['nullable', 'boolean'], 'days' => ['nullable', 'array'], 'days.*' => ['integer']],
            ['note.max' => 'Die Nachricht darf höchstens 300 Zeichen lang sein.'],
        );

        try {
            $this->team->apply($seminar, $this->actor($request), $data['note'] ?? null, $request->boolean('wants_lead'), array_key_exists('days', $data) ? array_map('intval', (array) $data['days']) : null);
        } catch (DomainException $exception) {
            return redirect()->route('seminar-applications.index')->withErrors(['apply' => $exception->getMessage()]);
        }

        return redirect()->route('seminar-applications.index')->with('success', 'dein Interesse ist eingetragen. Nach dem Stichtag sichtet die Koordination die Rückmeldungen und stellt das Team zusammen.');
    }

    public function withdraw(Request $request, Seminar $seminar): RedirectResponse
    {
        $application = SeminarApplication::query()->where('seminar_id', $seminar->id)->where('user_id', $this->actor($request)->id)->firstOrFail();

        try {
            $this->team->withdraw($application, $this->actor($request));
        } catch (DomainException $exception) {
            return redirect()->route('seminar-applications.index')->withErrors(['apply' => $exception->getMessage()]);
        }

        return redirect()->route('seminar-applications.index')->with('success', 'dein Interesse wurde zurückgezogen.');
    }

    /** Seminaransicht für bestätigte Teamende: Termine, freigegebene Unterlagen, Hinweis zur Seminarleitung. */
    public function show(Request $request, Seminar $seminar): View
    {
        $application = $this->memberApplication($request, $seminar);

        $seminar->load(['partner', 'sessions']);

        return view('seminars.team-seminar', [
            'seminar' => $seminar,
            'application' => $application,
            'documents' => $seminar->documents()->where('visible_to_team', true)->orderBy('kind')->orderBy('id')->get(),
        ]);
    }

    /** Freigegebenes Dokument für bestätigte Teamende herunterladen. */
    public function download(Request $request, Seminar $seminar, SeminarDocument $document): StreamedResponse
    {
        $this->memberApplication($request, $seminar);
        abort_unless($document->seminar_id === $seminar->id && $document->visible_to_team, 404);
        abort_unless(Storage::disk(SeminarDocument::DISK)->exists($document->path), 404);

        return Storage::disk(SeminarDocument::DISK)->download($document->path, $document->original_name, ['Content-Type' => $document->mime, 'X-Content-Type-Options' => 'nosniff']);
    }

    private function memberApplication(Request $request, Seminar $seminar): SeminarApplication
    {
        return SeminarApplication::query()->where('seminar_id', $seminar->id)->where('user_id', $this->actor($request)->id)
            ->where('status', ApplicationStatus::Confirmed->value)->firstOrFail();
    }

    public function calendar(Request $request): Response
    {
        return response($this->team->calendar($this->actor($request)), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="vdbs-seminare.ics"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}
