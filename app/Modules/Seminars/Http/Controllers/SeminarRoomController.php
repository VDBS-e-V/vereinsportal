<?php

namespace App\Modules\Seminars\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Seminars\Models\SeminarRoom;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Räumlichkeiten für Seminartermine (Bereich Koordination): Liste, Suche, Anlegen, Bearbeiten und Entfernen. */
class SeminarRoomController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $rooms = SeminarRoom::query()
            ->when($search !== '', fn ($query) => $query->matching($search))
            ->orderBy('active', 'desc')->orderBy('name')->orderBy('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        return view('seminar-rooms.index', [
            'rooms' => $rooms,
            'search' => $search,
            'total' => SeminarRoom::query()->count(),
            'canManage' => Gate::allows('seminars.manage'),
        ]);
    }

    /** Suche für die Auswahl im Termin-Dialog: nur aktive Räume, höchstens 20 Treffer. */
    public function search(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));

        $rooms = SeminarRoom::query()
            ->where('active', true)
            ->when($search !== '', fn ($query) => $query->matching($search))
            ->orderBy('name')->limit(20)->get();

        return response()->json($rooms->map(fn (SeminarRoom $room): array => ['id' => $room->id, 'label' => $room->label()])->values());
    }

    public function create(): View
    {
        return view('seminar-rooms.form', ['room' => null, 'values' => []]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = SeminarRoom::query()->create($this->validated($request) + ['active' => true]);

        return redirect()->route('seminar-rooms.index')->with('success', "Der Raum „{$room->name}“ wurde angelegt.");
    }

    public function edit(SeminarRoom $room): View
    {
        return view('seminar-rooms.form', ['room' => $room, 'values' => $room->only(array_merge(array_keys($this->fields()), ['active']))]);
    }

    public function update(Request $request, SeminarRoom $room): RedirectResponse
    {
        $room->update($this->validated($request) + ['active' => $request->boolean('active')]);

        return redirect()->route('seminar-rooms.index')->with('success', "Der Raum „{$room->name}“ wurde gespeichert.");
    }

    /** Ein Raum mit Terminen wird nur deaktiviert, damit die Termine ihren Raum behalten. */
    public function destroy(SeminarRoom $room): RedirectResponse
    {
        if ($room->sessions()->exists()) {
            $room->update(['active' => false]);

            return redirect()->route('seminar-rooms.index')->with('warning', "„{$room->name}“ hat Termine und wurde deshalb nur deaktiviert.");
        }

        $room->delete();

        return redirect()->route('seminar-rooms.index')->with('success', 'Der Raum wurde gelöscht.');
    }

    /** Felder des Raums mit ihren Prüfregeln. @return array<string, array<int, string>> */
    private function fields(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'street' => ['nullable', 'string', 'max:200'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:100'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:60'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'features' => ['nullable', 'string', 'max:1000'],
            'equipment' => ['nullable', 'string', 'max:1000'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:2000'],
        ];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $input = $request->all();

        // Eine Webseite ohne Protokoll wird als https:// gespeichert, z. B. „aula-sued.de“.
        if (isset($input['website']) && is_string($input['website']) && trim($input['website']) !== '' && ! preg_match('#^https?://#i', trim($input['website']))) {
            $input['website'] = 'https://'.trim($input['website']);
        }

        $request->merge(['website' => $input['website'] ?? null]);

        $data = $request->validate($this->fields(), [
            'name.required' => 'Bitte gib den Namen des Ortes an.',
            'contact_email.email' => 'Bitte gib eine gültige E-Mail-Adresse an.',
            'website.url' => 'Bitte gib eine gültige Webseite an.',
            'capacity.integer' => 'Die Kapazität muss eine ganze Zahl sein.',
            'capacity.min' => 'Die Kapazität muss mindestens 1 sein.',
            'capacity.max' => 'Bitte prüfen Sie die Kapazität.',
        ]);

        return array_map(fn ($value) => is_string($value) && trim($value) === '' ? null : (is_string($value) ? trim($value) : $value), $data);
    }
}
