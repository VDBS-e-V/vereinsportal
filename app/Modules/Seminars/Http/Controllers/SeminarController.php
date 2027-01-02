<?php

namespace App\Modules\Seminars\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Models\User;
use App\Modules\Partners\Models\Partner;
use App\Modules\Seminars\Enums\SeminarStatus;
use App\Modules\Seminars\Enums\SeminarType;
use App\Modules\Seminars\Models\Seminar;
use App\Modules\Seminars\Models\SeminarRoom;
use App\Modules\Seminars\Models\SeminarSession;
use App\Modules\Seminars\Services\SeminarAdministration;
use App\Modules\Seminars\Services\SeminarScope;
use App\Modules\Seminars\Services\TeamApplications;
use App\Modules\Seminars\Support\Money;
use App\Support\Html\RichText;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;

/**
 * Schulseminare (Bereich Koordination): Übersicht, Liste, Termine, Anlegen in drei Schritten, Bearbeiten, Status, Termine und Notizen.
 * Der Anlage-Assistent speichert den Entwurf in der Sitzung; erst der letzte Schritt legt das Seminar an.
 */
class SeminarController extends Controller
{
    private const PER_PAGE = 20;

    private const DRAFT_KEY = 'seminar_draft';

    /** Schritte des Anlage-Assistenten mit den Feldern, die auf der jeweiligen Seite stehen. */
    private const STEPS = [
        1 => ['label' => 'Schule und Leistung', 'fields' => ['title', 'type', 'large_event', 'partner_id', 'coordination_id']],
        2 => ['label' => 'Details und Honorar', 'fields' => ['grade_level', 'expected_participants', 'location_notes', 'honorarium', 'leader_rate']],
        3 => ['label' => 'Notiz und Prüfen', 'fields' => ['notes']],
    ];

    /** Unterseiten der Bearbeitung; die Felder je Seite entsprechen dem Anlage-Assistenten. */
    private const EDIT_STEPS = [1 => 'Schule und Leistung', 2 => 'Details und Honorar', 3 => 'Notiz'];

    public function __construct(
        private readonly SeminarAdministration $seminars,
        private readonly SeminarScope $scope,
    ) {}

    public function overview(): View
    {
        $statusCounts = Seminar::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('seminars.overview', [
            'statusCounts' => collect(SeminarStatus::cases())->mapWithKeys(fn (SeminarStatus $status): array => [$status->value => (int) ($statusCounts[$status->value] ?? 0)])->all(),
            'requests' => Seminar::query()->with('partner')->where('status', SeminarStatus::Request->value)->orderByDesc('created_at')->limit(6)->get(),
            'sessions' => SeminarSession::query()->with(['seminar.partner', 'room'])->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->limit(8)->get(),
            'rooms' => SeminarRoom::query()->where('active', true)->count(),
            'canManage' => Gate::allows('seminars.manage'),
        ]);
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = SeminarStatus::tryFrom((string) $request->query('status', ''));
        $type = SeminarType::tryFrom((string) $request->query('type', ''));

        $query = Seminar::query()
            ->with(['partner', 'sessions.room'])
            ->when($search !== '', function ($builder) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $builder->where(fn ($inner) => $inner->where('number', 'like', $like)->orWhere('title', 'like', $like)->orWhereHas('partner', fn ($partner) => $partner->where('name', 'like', $like)->orWhere('city', 'like', $like)));
            })
            ->when($status !== null, fn ($builder) => $builder->where('status', $status?->value))
            ->when($type !== null, fn ($builder) => $builder->where('type', $type?->value))
            ->orderByDesc('updated_at')->orderByDesc('id');

        $filters = ['q' => $search !== '' ? $search : null, 'status' => $status?->value, 'type' => $type?->value];

        $active = collect([
            $filters['q'] !== null ? ['label' => 'Suche: '.$filters['q'], 'href' => $request->fullUrlWithoutQuery(['q', 'page'])] : null,
            $status !== null ? ['label' => 'Status: '.$status->label(), 'href' => $request->fullUrlWithoutQuery(['status', 'page'])] : null,
            $type !== null ? ['label' => 'Leistung: '.$type->label(), 'href' => $request->fullUrlWithoutQuery(['type', 'page'])] : null,
        ])->filter()->values()->all();

        return view('seminars.index', [
            'seminars' => $query->paginate(self::PER_PAGE)->withQueryString(),
            'filters' => $filters,
            'active' => $active,
            'statusOptions' => SeminarStatus::options(),
            'typeOptions' => SeminarType::options(),
            'canManage' => Gate::allows('seminars.manage'),
        ]);
    }

    /** Alle Termine aller Seminare, standardmäßig die kommenden; mit „alle“ auch die vergangenen. */
    public function sessions(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $scope = $request->query('zeitraum') === 'alle' ? 'alle' : 'kommend';

        $query = SeminarSession::query()
            ->with(['seminar.partner', 'room'])
            ->join('seminars', 'seminars.id', '=', 'seminar_sessions.seminar_id')
            ->select('seminar_sessions.*')
            ->when($scope === 'kommend', fn ($builder) => $builder->where('seminar_sessions.starts_at', '>=', now()->startOfDay()))
            ->when($search !== '', function ($builder) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $builder->where(fn ($inner) => $inner
                    ->where('seminars.title', 'like', $like)->orWhere('seminars.number', 'like', $like)
                    ->orWhereExists(fn ($partner) => $partner->selectRaw('1')->from('partners')->whereColumn('partners.id', 'seminars.partner_id')->where('partners.name', 'like', $like))
                    ->orWhereExists(fn ($room) => $room->selectRaw('1')->from('seminar_rooms')->whereColumn('seminar_rooms.id', 'seminar_sessions.room_id')->where('seminar_rooms.name', 'like', $like)));
            })
            ->orderBy('seminar_sessions.starts_at')->orderBy('seminar_sessions.id');

        return view('seminars.sessions', [
            'sessions' => $query->paginate(self::PER_PAGE)->withQueryString(),
            'search' => $search,
            'scope' => $scope,
        ]);
    }

    /** Seite eines Seminars: Übersicht (ohne Unterseite) oder eine der Unterseiten aus seminarTabs(). */
    public function show(Seminar $seminar, ?string $page = null): View
    {
        $page ??= 'uebersicht';
        $tabs = $this->seminarTabs();

        abort_unless(array_key_exists($page, $tabs), 403);

        $seminar->load(['coordination', 'coordinator.person', 'partner', 'sessions.room', 'events.actor', 'createdBy.person', 'updatedBy.person', 'applications.user.person', 'applications.contact']);
        $team = app(TeamApplications::class);

        return view('seminars.show', [
            'seminar' => $seminar,
            'page' => $page,
            'tabs' => collect($tabs)->map(fn (string $label, string $key): array => [
                'label' => $label,
                'href' => $key === 'uebersicht' ? route('seminars.show', $seminar) : route('seminars.show', [$seminar, $key]),
                'current' => $key === $page,
            ])->values()->all(),
            'nextStatuses' => $seminar->status->next(),
            'canManage' => Gate::allows('seminars.manage'),
            'teamOpen' => $team->isOpen($seminar),
            'review' => $team->review($seminar),
            'suggestion' => Gate::allows('seminars.manage') && $seminar->status === SeminarStatus::Scheduled && $seminar->deadlinePassed() ? $team->suggest($seminar) : null,
            'competenceLabels' => (array) config('portal.team.competences', []),
        ]);
    }

    /**
     * Unterseiten des Seminars nach Berechtigung. Die Übersicht ist der Grundaufruf ohne Unterseite.
     * @return array<string, string>
     */
    private function seminarTabs(): array
    {
        $tabs = ['uebersicht' => 'Übersicht', 'termine' => 'Termine', 'team' => 'Team'];

        if (Gate::allows('seminars.documents') || Gate::allows('contracts.manage') || Gate::allows('letters.use')) {
            $tabs['unterlagen'] = 'Unterlagen';
        }

        if (Gate::allows('forms.view') || Gate::allows('feedback.manage')) {
            $tabs['auswertung'] = 'Auswertung';
        }

        $tabs['verlauf'] = 'Verlauf';

        return $tabs;
    }

    /** Anlage-Assistent, Schritt 1 bis 3. Die Angaben früherer Schritte stehen im Entwurf. */
    public function create(Request $request, ?int $step = 1): View|RedirectResponse
    {
        $step = max(1, min(count(self::STEPS), (int) $step));
        $draft = $this->draft();

        if ($request->query('schule') !== null && $step === 1) {
            $draft['partner_id'] = (int) $request->query('schule');
        }

        $actor = $this->actor($request);

        return view('seminars.create', [
            'step' => $step,
            'steps' => collect(self::STEPS)->map(fn (array $definition): string => $definition['label'])->values()->all(),
            'values' => $draft,
            'typeOptions' => SeminarType::options(),
            'schoolOptions' => $this->schoolOptions($actor),
            'coordinationOptions' => $this->scope->coordinations($actor)->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    /** Speichert einen Schritt im Entwurf und geht zum nächsten. */
    public function storeStep(Request $request, int $step): RedirectResponse
    {
        abort_unless(array_key_exists($step, self::STEPS), 404);

        $actor = $this->actor($request);
        $input = $this->normalize($request->all());

        $validator = Validator::make($input, $this->onlyRules($this->rules($actor, (bool) ($input['large_event'] ?? false)), self::STEPS[$step]['fields']), $this->messages());

        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        $validated = $validator->validated();
        $draft = $this->draft();

        foreach (self::STEPS[$step]['fields'] as $field) {
            $draft[$field] = $validated[$field] ?? null;
        }

        if ($step === 1 && ! (bool) ($validated['large_event'] ?? false)) {
            $draft['coordination_id'] = null;
        }

        session()->put(self::DRAFT_KEY, $draft);

        return $step < count(self::STEPS)
            ? redirect()->route('seminars.create', $step + 1)
            : redirect()->route('seminars.create', $step);
    }

    /** Legt das Seminar aus dem Entwurf an. Fehler springen zu dem Schritt, in dem sie stehen. */
    public function store(Request $request): RedirectResponse
    {
        $actor = $this->actor($request);

        // Gesendete Felder (z. B. die Notiz auf Schritt 3) ergänzen den Entwurf; was fehlt, bleibt aus den früheren Schritten.
        $draft = array_merge($this->draft(), $this->normalize($request->only($this->allFields())));
        session()->put(self::DRAFT_KEY, $draft);

        try {
            $seminar = $this->seminars->create($this->payload($draft, $actor), $actor);
        } catch (ValidationException $exception) {
            $step = $this->stepOf(array_key_first($exception->errors()));

            return redirect()->route('seminars.create', $step)->withErrors($exception->errors())->withInput($draft);
        }

        session()->forget(self::DRAFT_KEY);

        return redirect()->route('seminars.show', $seminar)->with('success', 'Das Seminar wurde angelegt.');
    }

    /** Bearbeiten in drei Unterseiten: Schule und Leistung, Details und Honorar, Notiz. */
    public function edit(Request $request, Seminar $seminar, ?int $step = 1): View
    {
        $step = max(1, min(count(self::STEPS), (int) $step));
        $actor = $this->actor($request);

        return view('seminars.edit', [
            'seminar' => $seminar,
            'step' => $step,
            'steps' => self::EDIT_STEPS,
            'values' => $this->editValues($seminar),
            'typeOptions' => SeminarType::options(),
            'schoolOptions' => $this->schoolOptions($actor, $seminar->partner_id),
            'coordinationOptions' => $this->scope->coordinations($actor)->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    /** Speichert nur die Felder einer Unterseite; die übrigen Angaben des Seminars bleiben unverändert. */
    public function updateStep(Request $request, Seminar $seminar, int $step): RedirectResponse
    {
        abort_unless(array_key_exists($step, self::STEPS), 404);

        $actor = $this->actor($request);
        $fields = self::STEPS[$step]['fields'];
        $stepInput = $this->normalize($request->only($fields));

        // Die Großveranstaltung steht auf der ersten Unterseite; auf den anderen gilt der gespeicherte Wert.
        $large = $step === 1 ? $request->boolean('large_event') : (bool) $seminar->large_event;
        $stepInput['large_event'] = $large;

        $validator = Validator::make($stepInput, $this->onlyRules($this->rules($actor, $large), $fields), $this->messages());

        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        $input = array_merge($this->editValues($seminar), $validator->validated(), ['large_event' => $large]);

        $this->seminars->update($seminar, $this->payload($input, $actor), $actor);

        return redirect()->route('seminars.edit', [$seminar, $step])->with('success', 'Die Angaben wurden gespeichert.');
    }

    /** Aktuelle Angaben des Seminars als Formularwerte. @return array<string, mixed> */
    private function editValues(Seminar $seminar): array
    {
        $values = array_merge($seminar->only(['title', 'partner_id', 'grade_level', 'expected_participants', 'notes', 'location_notes', 'large_event']), ['type' => $seminar->type->value, 'coordination_id' => $seminar->coordination_id]);
        $values['honorarium'] = $seminar->honorarium_cents !== null ? Money::toInput($seminar->honorarium_cents) : null;
        $values['leader_rate'] = $seminar->leader_rate_cents !== null ? Money::toInput($seminar->leader_rate_cents) : null;

        return $values;
    }

    public function destroy(Request $request, Seminar $seminar): RedirectResponse
    {
        try {
            $this->seminars->delete($seminar, $this->actor($request));
        } catch (DomainException $exception) {
            return redirect()->route('seminars.show', $seminar)->with('warning', $exception->getMessage());
        }

        return redirect()->route('seminars.index')->with('success', 'Das Seminar wurde gelöscht.');
    }

    public function status(Request $request, Seminar $seminar): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(SeminarStatus::class)],
            'comment' => ['nullable', 'string', 'max:500'],
        ], ['status.required' => 'Bitte wählen Sie den neuen Status.', 'status.enum' => 'Bitte wählen Sie einen gültigen Status.']);

        if ($data['status'] === SeminarStatus::Completed->value) {
            return redirect()->route('seminars.closure', $seminar);
        }

        try {
            $this->seminars->changeStatus($seminar, SeminarStatus::from($data['status']), $this->actor($request), $data['comment'] ?? null);
        } catch (DomainException $exception) {
            return redirect()->route('seminars.show', $seminar)->with('warning', $exception->getMessage());
        }

        return redirect()->route('seminars.show', $seminar)->with('success', 'Der Status wurde geändert.');
    }

    public function note(Request $request, Seminar $seminar): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:500']], ['note.required' => 'Bitte schreiben Sie die Notiz.']);

        $this->seminars->note($seminar, $data['note'], $this->actor($request));

        return redirect()->route('seminars.show', [$seminar, 'verlauf'])->with('success', 'Die Notiz wurde gespeichert.');
    }

    public function storeSession(Request $request, Seminar $seminar): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before_or_equal:'.now()->addYears(3)->toDateString()],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i', 'after:start'],
            'room_id' => ['nullable', 'integer', Rule::exists('seminar_rooms', 'id')->where('active', true)],
            'location' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'date.required' => 'Bitte gib das Datum an.',
            'date.date_format' => 'Bitte gib das Datum an.',
            'date.after_or_equal' => 'Bitte prüfen Sie das Datum.',
            'date.before_or_equal' => 'Bitte prüfen Sie das Datum.',
            'start.required' => 'Bitte gib den Beginn an.',
            'start.date_format' => 'Bitte gib den Beginn an, z. B. 09:00.',
            'end.required' => 'Bitte gib das Ende an.',
            'end.date_format' => 'Bitte gib das Ende an, z. B. 15:30.',
            'end.after' => 'Das Ende muss nach dem Beginn liegen.',
            'room_id.exists' => 'Bitte wählen Sie einen Raum aus der Liste.',
        ]);

        $this->seminars->addSession($seminar, $data, $this->actor($request));

        return redirect()->route('seminars.show', [$seminar, 'termine'])->with('success', 'Der Termin wurde eingetragen.');
    }

    public function destroySession(Request $request, Seminar $seminar, SeminarSession $session): RedirectResponse
    {
        abort_unless($session->seminar_id === $seminar->id, 404);

        $this->seminars->removeSession($seminar, $session, $this->actor($request));

        return redirect()->route('seminars.show', [$seminar, 'termine'])->with('success', 'Der Termin wurde entfernt.');
    }

    /**
     * Schulen und Koordinationen, die der Nutzer wählen darf. Die aktuelle Schule bleibt wählbar, auch wenn sie nicht mehr
     * zur Partnerschaft gehört (Bearbeiten alter Seminare).
     *
     * @return array<int, string>
     */
    private function schoolOptions(User $actor, ?int $current = null): array
    {
        $schools = $this->scope->schools($actor)->with('coordination')->orderBy('name')->get();

        if ($current !== null && ! $schools->contains('id', $current)) {
            $schools = $schools->merge(Partner::query()->whereKey($current)->with('coordination')->get());
        }

        return $schools->mapWithKeys(fn (Partner $partner): array => [$partner->id => $partner->name.($partner->city ? ' ('.$partner->city.')' : '').' · '.($partner->coordination?->name ?? 'ohne Koordination')])->all();
    }

    /**
     * Prüft alle Angaben eines Seminars (Entwurf oder Formular) und bereitet sie für den Dienst vor.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function payload(array $input, User $actor): array
    {
        $input = $this->normalize($input);
        $large = (bool) ($input['large_event'] ?? false);

        $validator = Validator::make($input, $this->rules($actor, $large), $this->messages());

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();
        $data['large_event'] = $large;

        if ($large) {
            if (blank($data['coordination_id'] ?? null)) {
                throw ValidationException::withMessages(['coordination_id' => 'Bitte wählen Sie die zuständige Koordination.']);
            }
        } else {
            $data['coordination_id'] = Partner::query()->whereKey($data['partner_id'])->value('coordination_id');

            if ($data['coordination_id'] === null) {
                throw ValidationException::withMessages(['partner_id' => 'Dieser Schule ist noch keine Koordination zugeordnet. Ordne sie unter Koordinationen zu.']);
            }
        }

        // Honorar in Euro eingetragen, gespeichert als Cent; leer heißt „noch nicht eingetragen“.
        foreach (['honorarium' => 'honorarium_cents', 'leader_rate' => 'leader_rate_cents'] as $field => $column) {
            $data[$column] = blank($data[$field] ?? null) ? null : Money::parseEuro((string) $data[$field]);
            unset($data[$field]);
        }

        return $data;
    }

    /**
     * Regeln für alle Angaben. Schule und Koordination nur aus dem Kreis, den der Nutzer sehen darf.
     *
     * @return array<string, array<int, mixed>>
     */
    private function rules(User $actor, bool $large): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::enum(SeminarType::class)],
            'large_event' => ['nullable', 'boolean'],
            'partner_id' => [Rule::requiredIf(! $large), 'nullable', 'integer', Rule::in($this->scope->schools($actor)->pluck('id')->all())],
            'coordination_id' => [Rule::requiredIf($large), 'nullable', 'integer', Rule::in($this->scope->coordinations($actor)->pluck('id')->all())],
            'grade_level' => ['nullable', 'string', 'max:100'],
            'expected_participants' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'location_notes' => ['nullable', 'string', 'max:500'],
            'honorarium' => ['nullable', 'string', 'max:12', $this->euroRule()],
            'leader_rate' => ['nullable', 'string', 'max:12', $this->euroRule()],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /** @return \Closure(string, mixed, \Closure): void */
    private function euroRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (filled($value) && Money::parseEuro((string) $value) === null) {
                $fail('Bitte gib den Betrag in Euro an, z. B. 32,50.');
            }
        };
    }

    /**
     * @param  array<string, array<int, mixed>>  $rules
     * @param  list<string>  $fields
     * @return array<string, array<int, mixed>>
     */
    private function onlyRules(array $rules, array $fields): array
    {
        return array_intersect_key($rules, array_flip($fields));
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'title.required' => 'Bitte gib einen Titel ein.',
            'type.required' => 'Bitte wählen Sie die Leistung.',
            'type.enum' => 'Bitte wählen Sie eine bekannte Leistung.',
            'partner_id.required' => 'Bitte wählen Sie die Schule oder markieren Sie das Seminar als Großveranstaltung.',
            'partner_id.in' => 'Bitte wählen Sie eine Schule aus der Liste.',
            'coordination_id.in' => 'Bitte wählen Sie eine Koordination aus der Liste.',
            'expected_participants.integer' => 'Die Teilnehmerzahl muss eine ganze Zahl sein.',
            'expected_participants.min' => 'Die Teilnehmerzahl muss mindestens 1 sein.',
            'expected_participants.max' => 'Bitte prüfen Sie die Teilnehmerzahl.',
        ];
    }

    /** Leere Texte werden zu null, Rich-Text der Notiz wird bereinigt. @param  array<string, mixed>  $input  @return array<string, mixed> */
    private function normalize(array $input): array
    {
        if (array_key_exists('notes', $input)) {
            $input['notes'] = RichText::clean($input['notes']);
        }

        return $input;
    }

    /** @return array<string, mixed> */
    private function draft(): array
    {
        return (array) session(self::DRAFT_KEY, []);
    }

    /** @return list<string> alle Felder des Assistenten */
    private function allFields(): array
    {
        return array_values(array_unique(array_merge(...array_column(self::STEPS, 'fields'))));
    }

    /** Schritt, auf dem ein Feld steht (für die Fehlerrückkehr). */
    private function stepOf(?string $field): int
    {
        foreach (self::STEPS as $number => $definition) {
            if ($field !== null && in_array($field, $definition['fields'], true)) {
                return $number;
            }
        }

        return 1;
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}
