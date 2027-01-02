<?php

namespace App\Modules\Seminars\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Models\User;
use App\Modules\Seminars\Enums\ApplicationStatus;
use App\Modules\Seminars\Models\Seminar;
use App\Modules\Seminars\Models\SeminarApplication;
use App\Modules\Seminars\Services\SeminarAdministration;
use App\Modules\Seminars\Services\TeamApplications;
use App\Modules\Seminars\Services\TeamInvites;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Bedarf an Teamenden und Entscheidung über Bewerbungen (Bereich Koordination, Berechtigung seminars.manage). */
class SeminarTeamController extends Controller
{
    public function __construct(private readonly TeamApplications $team, private readonly SeminarAdministration $seminars) {}

    public function need(Request $request, Seminar $seminar): RedirectResponse
    {
        $needed = (int) $request->input('team_needed', 0);

        $data = $request->validate([
            'team_needed' => ['nullable', 'integer', 'min:0', 'max:20'],
            'application_deadline' => [$needed > 0 ? 'required' : 'nullable', 'date'],
            'team_competences' => ['nullable', 'array'],
            'team_competences.*' => ['string', Rule::in(array_keys((array) config('portal.team.competences', [])))],
        ], [
            'team_needed.integer' => 'Bitte gib eine ganze Zahl ein.',
            'team_needed.max' => 'Der Bedarf darf höchstens 20 Teamende betragen.',
            'team_needed.min' => 'Der Bedarf darf nicht negativ sein.',
            'application_deadline.required' => 'Bitte nennen Sie einen Stichtag, bis zu dem Teamende Interesse bekunden können.',
            'application_deadline.date' => 'Bitte gib ein gültiges Datum ein.',
        ]);

        $this->team->setNeed($seminar, $needed > 0 ? $needed : null, filled($data['application_deadline'] ?? null) ? Carbon::parse($data['application_deadline']) : null, (array) ($data['team_competences'] ?? []), $this->actor($request));

        return redirect()->route('seminars.show', [$seminar, 'team'])->with('success', 'Bedarf, Stichtag und gesuchte Kompetenzen wurden gespeichert.');
    }

    public function contract(Request $request, Seminar $seminar): RedirectResponse
    {
        $data = $request->validate(['confirmed' => ['required', 'boolean']]);

        $this->seminars->setContractConfirmed($seminar, (bool) $data['confirmed'], $this->actor($request));

        return redirect()->route('seminars.show', [$seminar, 'team'])->with('success', $data['confirmed'] ? 'Der Schulvertrag ist bestätigt.' : 'Die Bestätigung wurde zurückgenommen.');
    }

    public function sendDays(Request $request, Seminar $seminar): RedirectResponse
    {
        try {
            $sent = $this->team->sendTeamDays($seminar, $this->actor($request));
        } catch (DomainException $exception) {
            return redirect()->route('seminars.show', [$seminar, 'team'])->with('error', $exception->getMessage());
        }

        return redirect()->route('seminars.show', [$seminar, 'team'])->with('success', 'Der Einsatzplan wurde an '.$sent.' Personen gesendet.');
    }

    public function publish(Request $request, Seminar $seminar): RedirectResponse
    {
        try {
            $sent = $this->team->publish($seminar, $this->actor($request));
        } catch (DomainException $exception) {
            return redirect()->route('seminars.show', [$seminar, 'team'])->with('error', $exception->getMessage());
        }

        $message = 'Das Seminar ist jetzt für das Team ausgeschrieben.';
        $message .= $sent === 1 ? ' Die Ausschreibung ging an 1 Person.' : " Die Ausschreibung ging an {$sent} Personen.";

        return redirect()->route('seminars.show', [$seminar, 'team'])->with('success', $message);
    }

    public function unpublish(Request $request, Seminar $seminar): RedirectResponse
    {
        try {
            $this->team->unpublish($seminar, $this->actor($request));
        } catch (DomainException $exception) {
            return redirect()->route('seminars.show', [$seminar, 'team'])->with('error', $exception->getMessage());
        }

        return redirect()->route('seminars.show', [$seminar, 'team'])->with('success', 'Die Ausschreibung wurde zurückgezogen.');
    }

    /** Neuen Bewerbungslink erzeugen; der Link wird einmalig angezeigt. */
    public function createInvite(Request $request, Seminar $seminar): RedirectResponse
    {
        if (! $this->team->isOpen($seminar)) {
            return redirect()->route('seminars.show', [$seminar, 'team'])->withErrors(['team' => 'Einen Bewerbungslink gibt es nur für terminierte Seminare mit Bedarf und Stichtag in der Zukunft.']);
        }

        $created = app(TeamInvites::class)->create($seminar, $this->actor($request));

        return redirect()->route('seminars.show', [$seminar, 'team'])->with('success', 'Der Bewerbungslink wurde erzeugt. Kopiere ihn jetzt, später ist er nicht mehr lesbar.')->with('invite_link', $created['link']);
    }

    public function revokeInvite(Request $request, Seminar $seminar): RedirectResponse
    {
        $count = app(TeamInvites::class)->revoke($seminar, $this->actor($request));

        return redirect()->route('seminars.show', [$seminar, 'team'])->with('success', $count > 0 ? 'Der Bewerbungslink wurde gesperrt.' : 'Es gab keinen gültigen Bewerbungslink.');
    }

    public function suggestion(Request $request, Seminar $seminar): RedirectResponse
    {
        try {
            $count = $this->team->applySuggestion($seminar, $this->actor($request));
        } catch (DomainException $exception) {
            return redirect()->route('seminars.show', [$seminar, 'team'])->withErrors(['team' => $exception->getMessage()]);
        }

        return redirect()->route('seminars.show', [$seminar, 'team'])->with('success', $count === 0 ? 'Es gab keinen Vorschlag zu übernehmen.' : $count.' Person(en) sind jetzt im Team und werden benachrichtigt.');
    }

    public function note(Request $request, Seminar $seminar, SeminarApplication $application): RedirectResponse
    {
        abort_unless($application->seminar_id === $seminar->id, 404);

        $data = $request->validate(['internal_note' => ['nullable', 'string', 'max:300']], ['internal_note.max' => 'Die Notiz darf höchstens 300 Zeichen lang sein.']);

        $this->team->note($application, $data['internal_note'] ?? null);

        return redirect()->route('seminars.show', [$seminar, 'team'])->with('success', 'Die Notiz wurde gespeichert.');
    }

    /** Setzt oder nimmt die Seminarleitung für eine bestätigte Person (Grundlage für den Zuschlag im Vertrag). */
    public function lead(Seminar $seminar, SeminarApplication $application): RedirectResponse
    {
        abort_unless($application->seminar_id === $seminar->id, 404);

        if ($application->status !== ApplicationStatus::Confirmed) {
            return redirect()->route('seminars.show', [$seminar, 'team'])->with('error', 'Die Seminarleitung kann nur eine Person im Team übernehmen.');
        }

        $application->forceFill(['is_lead' => ! $application->is_lead])->save();

        return redirect()->route('seminars.show', [$seminar, 'team'])->with('success', $application->is_lead ? 'Die Person leitet das Seminar.' : 'Die Person leitet das Seminar nicht mehr.');
    }

    public function decide(Request $request, Seminar $seminar, SeminarApplication $application, string $decision): RedirectResponse
    {
        abort_unless($application->seminar_id === $seminar->id && in_array($decision, ['bestaetigen', 'ablehnen'], true), 404);

        try {
            $this->team->decide($application, $decision === 'bestaetigen' ? ApplicationStatus::Confirmed : ApplicationStatus::Declined, $this->actor($request));
        } catch (DomainException $exception) {
            return redirect()->route('seminars.show', [$seminar, 'team'])->withErrors(['team' => $exception->getMessage()]);
        }

        return redirect()->route('seminars.show', [$seminar, 'team'])->with('success', $decision === 'bestaetigen' ? 'Die Person ist im Team und wird benachrichtigt.' : 'Die Person wurde nicht berücksichtigt und wird benachrichtigt.');
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}
