<?php

namespace App\Modules\Partners\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Models\User;
use App\Modules\Partners\Models\Coordination;
use App\Modules\Seminars\Support\CoordinationRecipients;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Koordinationen (Teams, fest an Schulen gebunden): Name, Mitglieder und die zugeordneten Schulen. */
class CoordinationController extends Controller
{
    public function index(): View
    {
        return view('coordinations.index', [
            'coordinations' => Coordination::query()->with(['members.person'])->withCount('partners')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(null, ['name' => '', 'email' => '', 'members' => []]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);

        $coordination = Coordination::query()->create(['name' => $data['name'], 'email' => $data['email']]);
        $coordination->members()->sync($data['members']);

        return redirect()->route('coordinations.index')->with('success', 'Die Koordination „'.$coordination->name.'“ wurde angelegt.');
    }

    public function edit(Coordination $coordination): View
    {
        return $this->form($coordination, ['name' => $coordination->name, 'email' => $coordination->email, 'members' => $coordination->members()->pluck('users.id')->all()]);
    }

    public function update(Request $request, Coordination $coordination): RedirectResponse
    {
        $data = $this->validated($request, $coordination);

        $coordination->forceFill(['name' => $data['name'], 'email' => $data['email']])->save();
        $coordination->members()->sync($data['members']);

        return redirect()->route('coordinations.index')->with('success', 'Die Koordination „'.$coordination->name.'“ wurde gespeichert.');
    }

    /** @return array{name: string, email: string, members: list<int>} */
    private function validated(Request $request, ?Coordination $coordination): array
    {
        $memberIds = CoordinationRecipients::users()->pluck('id')->all();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('coordinations', 'name')->ignore($coordination?->id)],
            'email' => ['required', 'email:rfc', 'max:190'],
            'members' => ['nullable', 'array'],
            'members.*' => ['integer', Rule::in($memberIds)],
        ], [
            'name.required' => 'Bitte geben Sie einen Namen für die Koordination ein.',
            'name.unique' => 'Es gibt schon eine Koordination mit diesem Namen.',
            'email.required' => 'Bitte geben Sie die E-Mail-Adresse der Koordination ein.',
            'email.email' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.',
            'members.*.in' => 'Bitte wählen Sie nur Personen mit der Rolle Koordination.',
        ]);

        return ['name' => trim($data['name']), 'email' => mb_strtolower(trim($data['email'])), 'members' => array_values(array_map('intval', $data['members'] ?? []))];
    }

    /** @param  array<string, mixed>  $values */
    private function form(?Coordination $coordination, array $values): View
    {
        $memberOptions = CoordinationRecipients::users()->load('person')
            ->mapWithKeys(fn (User $user): array => [$user->id => $user->person?->fullName() ?: $user->email])->all();

        return view('coordinations.form', [
            'coordination' => $coordination,
            'values' => $values,
            'memberOptions' => $memberOptions,
            'schools' => $coordination?->partners()->orderBy('name')->get() ?? collect(),
        ]);
    }
}
