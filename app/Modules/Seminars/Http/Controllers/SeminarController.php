<?php

namespace App\Modules\Seminars\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Models\User;
use App\Modules\Forms\Models\CostCenter;
use App\Modules\Partners\Enums\PartnerType;
use App\Modules\Partners\Models\Coordination;
use App\Modules\Partners\Models\Partner;
use App\Modules\Seminars\Enums\SeminarStatus;
use App\Modules\Seminars\Enums\SeminarType;
use App\Modules\Seminars\Models\Seminar;
use App\Modules\Seminars\Models\SeminarSession;
use App\Modules\Seminars\Services\SeminarAdministration;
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

/** Schulseminare (Bereich Koordination): Liste, Details, Anlegen, Bearbeiten, Status, Termine und Notizen. */
class SeminarController extends Controller
{
    private const PER_PAGE = 20;

    public function __construct(private readonly SeminarAdministration $seminars) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = SeminarStatus::tryFrom((string) $request->query('status', ''));
        $type = SeminarType::tryFrom((string) $request->query('type', ''));

        $query = Seminar::query()
            ->with(['partner', 'sessions'])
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
            'stats' => [
                'total' => Seminar::query()->count(),
                'open' => Seminar::query()->whereIn('status', [SeminarStatus::Request->value, SeminarStatus::Planning->value])->count(),
                'planned' => Seminar::query()->whereIn('status', [SeminarStatus::Scheduled->value, SeminarStatus::Confirmed->value])->count(),
            ],
            'canManage' => Gate::allows('seminars.manage'),
        ]);
    }

    public function show(Seminar $seminar): View
    {
        $seminar->load(['coordination', 'coordinator.person', 'partner', 'sessions', 'events.actor', 'createdBy.person', 'updatedBy.person', 'applications.user.person', 'applications.contact']);
        $team = app(TeamApplications::class);

        return view('seminars.show', [
            'seminar' => $seminar,
            'nextStatuses' => $seminar->status->next(),
            'canManage' => Gate::allows('seminars.manage'),
            'teamOpen' => $team->isOpen($seminar),
            'review' => $team->review($seminar),
            'suggestion' => Gate::allows('seminars.manage') && $seminar->status === SeminarStatus::Scheduled && $seminar->deadlinePassed() ? $team->suggest($seminar) : null,
            'competenceLabels' => (array) config('portal.team.competences', []),
        ]);
    }

    public function create(Request $request): View
    {
        $partnerId = (int) $request->query('schule', 0);

        return view('seminars.form', $this->formData(null, ['partner_id' => $partnerId > 0 ? $partnerId : null, 'type' => SeminarType::SvDays->value]));
    }

    public function store(Request $request): RedirectResponse
    {
        $seminar = $this->seminars->create($this->validated($request), $this->actor($request));

        return redirect()->route('seminars.show', $seminar)->with('success', 'Das Seminar wurde angelegt.');
    }

    public function edit(Seminar $seminar): View
    {
        $values = array_merge($seminar->only(['title', 'partner_id', 'grade_level', 'expected_participants', 'notes', 'classes_count', 'location_notes', 'cost_center', 'large_event']), ['type' => $seminar->type->value, 'coordination_id' => $seminar->coordination_id]);
        $values['honorarium'] = $seminar->honorarium_cents !== null ? Money::toInput($seminar->honorarium_cents) : null;
        $values['leader_rate'] = $seminar->leader_rate_cents !== null ? Money::toInput($seminar->leader_rate_cents) : null;

        return view('seminars.form', $this->formData($seminar, $values));
    }

    public function update(Request $request, Seminar $seminar): RedirectResponse
    {
        $this->seminars->update($seminar, $this->validated($request), $this->actor($request));

        return redirect()->route('seminars.show', $seminar)->with('success', 'Die Angaben wurden gespeichert.');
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

        return redirect()->route('seminars.show', $seminar)->with('success', 'Die Notiz wurde gespeichert.');
    }

    public function storeSession(Request $request, Seminar $seminar): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before_or_equal:'.now()->addYears(3)->toDateString()],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i', 'after:start'],
            'location' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'date.required' => 'Bitte geben Sie das Datum an.',
            'date.date_format' => 'Bitte geben Sie das Datum an.',
            'date.after_or_equal' => 'Bitte prüfen Sie das Datum.',
            'date.before_or_equal' => 'Bitte prüfen Sie das Datum.',
            'start.required' => 'Bitte geben Sie den Beginn an.',
            'start.date_format' => 'Bitte geben Sie den Beginn an, z. B. 09:00.',
            'end.required' => 'Bitte geben Sie das Ende an.',
            'end.date_format' => 'Bitte geben Sie das Ende an, z. B. 15:30.',
            'end.after' => 'Das Ende muss nach dem Beginn liegen.',
        ]);

        $this->seminars->addSession($seminar, $data, $this->actor($request));

        return redirect()->route('seminars.show', $seminar)->with('success', 'Der Termin wurde eingetragen.');
    }

    public function destroySession(Request $request, Seminar $seminar, SeminarSession $session): RedirectResponse
    {
        abort_unless($session->seminar_id === $seminar->id, 404);

        $this->seminars->removeSession($seminar, $session, $this->actor($request));

        return redirect()->route('seminars.show', $seminar)->with('success', 'Der Termin wurde entfernt.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $request->merge(['notes' => RichText::clean($request->input('notes'))]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::enum(SeminarType::class)],
            'large_event' => ['nullable', 'boolean'],
            'partner_id' => [Rule::requiredIf(fn (): bool => ! $request->boolean('large_event')), 'nullable', 'integer', Rule::exists('partners', 'id')->where('type', PartnerType::School->value)],
            'grade_level' => ['nullable', 'string', 'max:100'],
            'expected_participants' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'classes_count' => ['nullable', 'integer', 'min:1', 'max:200'],
            'location_notes' => ['nullable', 'string', 'max:500'],
            'cost_center' => ['nullable', 'string', 'max:40'],
            'coordination_id' => ['nullable', 'integer', Rule::exists('coordinations', 'id')],
            'honorarium' => ['nullable', 'string', 'max:12'],
            'leader_rate' => ['nullable', 'string', 'max:12'],
        ], [
            'classes_count.integer' => 'Die Anzahl der Klassen muss eine ganze Zahl sein.',
            'classes_count.min' => 'Die Anzahl der Klassen muss mindestens 1 sein.',
            'classes_count.max' => 'Bitte prüfen Sie die Anzahl der Klassen.',
            'coordination_id.exists' => 'Bitte wählen Sie eine Koordination aus der Liste.',
            'title.required' => 'Bitte geben Sie einen Titel ein.',
            'type.required' => 'Bitte wählen Sie die Leistung.',
            'type.enum' => 'Bitte wählen Sie eine bekannte Leistung.',
            'partner_id.required' => 'Bitte wählen Sie die Schule oder markieren Sie das Seminar als Großveranstaltung.',
            'partner_id.exists' => 'Bitte wählen Sie eine Schule aus der Liste.',
            'expected_participants.integer' => 'Die Teilnehmerzahl muss eine ganze Zahl sein.',
            'expected_participants.min' => 'Die Teilnehmerzahl muss mindestens 1 sein.',
            'expected_participants.max' => 'Bitte prüfen Sie die Teilnehmerzahl.',
        ]);

        // Zuständig ist die Koordination der Schule; bei einer Großveranstaltung wählt man sie selbst.
        $data['large_event'] = $request->boolean('large_event');

        if ($data['large_event']) {
            if (blank($data['coordination_id'] ?? null)) {
                throw ValidationException::withMessages(['coordination_id' => 'Bitte wählen Sie die zuständige Koordination.']);
            }
        } else {
            $data['coordination_id'] = Partner::query()->whereKey($data['partner_id'])->value('coordination_id');

            if ($data['coordination_id'] === null) {
                throw ValidationException::withMessages(['partner_id' => 'Dieser Schule ist noch keine Koordination zugeordnet. Ordnen Sie sie unter Koordinationen zu.']);
            }
        }

        // Honorar in Euro eingetragen, gespeichert als Cent; leer heißt „noch nicht eingetragen“.
        foreach (['honorarium' => 'honorarium_cents', 'leader_rate' => 'leader_rate_cents'] as $input => $column) {
            $cents = blank($data[$input] ?? null) ? null : Money::parseEuro((string) $data[$input]);

            if (filled($data[$input] ?? null) && $cents === null) {
                throw ValidationException::withMessages([$input => 'Bitte geben Sie den Betrag in Euro an, z. B. 32,50.']);
            }

            $data[$column] = $cents;
            unset($data[$input]);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function formData(?Seminar $seminar, array $values): array
    {
        return [
            'seminar' => $seminar,
            'values' => $values,
            'typeOptions' => SeminarType::options(),
            'costCenterOptions' => $this->costCenterOptions((string) ($values['cost_center'] ?? '')),
            'coordinationOptions' => Coordination::query()->orderBy('name')->pluck('name', 'id')->all(),
            'partnerOptions' => Partner::query()->where('type', PartnerType::School->value)->with('coordination')->orderBy('name')->get()
                ->mapWithKeys(fn (Partner $partner): array => [$partner->id => $partner->name.($partner->city ? ' ('.$partner->city.')' : '').' · '.($partner->coordination?->name ?? 'ohne Koordination')])->all(),
        ];
    }

    /** Aktive Kostenstellen (Code => Code · Name); ein bisheriger Freitext bleibt wählbar. @return array<string, string> */
    private function costCenterOptions(string $current): array
    {
        $options = CostCenter::query()->where('active', true)->orderBy('code')->get()->mapWithKeys(fn ($center): array => [$center->code => $center->code.' · '.$center->name])->all();

        if ($current !== '' && ! array_key_exists($current, $options)) {
            $options[$current] = $current;
        }

        return $options;
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}
