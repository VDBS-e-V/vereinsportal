<?php

namespace App\Modules\Qualifications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Models\User;
use App\Modules\Qualifications\Models\Qualification;
use App\Modules\Qualifications\Models\QualificationAssignment;
use App\Modules\Qualifications\Services\Qualifications;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Qualifikationsverwaltung aus Sicht der Koordination (VP-01): Katalog pflegen, Zuweisung und Entzug je Konto. */
class QualificationController extends Controller
{
    public function __construct(private readonly Qualifications $qualifications) {}

    public function index(): View
    {
        $qualifications = Qualification::query()->withCount(['assignments' => fn ($query) => $query->active()])->orderByDesc('active')->orderBy('name')->get();

        return view('qualifications.index', [
            'qualifications' => $qualifications,
            'canManage' => Gate::allows('team.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $this->qualifications->create($data, $this->actor($request));

        return redirect()->route('qualifications.index')->with('success', 'Die Qualifikation „'.$data['name'].'“ wurde angelegt.');
    }

    public function update(Request $request, Qualification $qualification): RedirectResponse
    {
        $data = $this->validated($request, $qualification);

        $this->qualifications->update($qualification, $data, $this->actor($request));

        return redirect()->route('qualifications.index')->with('success', 'Die Qualifikation wurde geändert.');
    }

    public function deactivate(Request $request, Qualification $qualification): RedirectResponse
    {
        $this->qualifications->deactivate($qualification, $this->actor($request));

        return redirect()->route('qualifications.index')->with('success', 'Die Qualifikation „'.$qualification->name.'“ wurde deaktiviert.');
    }

    public function reactivate(Request $request, Qualification $qualification): RedirectResponse
    {
        $this->qualifications->reactivate($qualification, $this->actor($request));

        return redirect()->route('qualifications.index')->with('success', 'Die Qualifikation „'.$qualification->name.'“ wurde reaktiviert.');
    }

    public function assign(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'qualification_id' => ['required', 'integer', Rule::exists('qualifications', 'id')],
        ], [
            'qualification_id.required' => 'Bitte wählen Sie eine Qualifikation.',
            'qualification_id.exists' => 'Bitte wählen Sie eine Qualifikation aus der Liste.',
        ]);

        $qualification = Qualification::query()->findOrFail($data['qualification_id']);

        try {
            $this->qualifications->assign($user, $qualification, $this->actor($request));
        } catch (DomainException $exception) {
            return redirect()->route('team-onboarding.show', $user)->with('warning', $exception->getMessage());
        }

        return redirect()->route('team-onboarding.show', $user)->with('success', 'Die Qualifikation „'.$qualification->name.'“ wurde zugewiesen.');
    }

    public function revoke(Request $request, QualificationAssignment $assignment): RedirectResponse
    {
        $assignment->loadMissing('qualification');
        $name = $assignment->qualification?->name;
        $user = $assignment->user_id;

        $this->qualifications->revoke($assignment, $this->actor($request));

        return redirect()->route('team-onboarding.show', $user)->with('success', 'Die Qualifikation „'.$name.'“ wurde entzogen.');
    }

    /** @return array{name: string, description: ?string} */
    private function validated(Request $request, ?Qualification $qualification = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('qualifications', 'name')->ignore($qualification)],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Bitte geben Sie einen Namen an.',
            'name.max' => 'Der Name darf höchstens 150 Zeichen lang sein.',
            'name.unique' => 'Diese Qualifikation gibt es bereits.',
            'description.max' => 'Die Beschreibung darf höchstens 2000 Zeichen lang sein.',
        ]);

        if (trim($data['name']) === '') {
            throw ValidationException::withMessages(['name' => 'Bitte geben Sie einen Namen an.']);
        }

        return $data;
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}
