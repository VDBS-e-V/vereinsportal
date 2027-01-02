<?php

namespace App\Modules\Partners\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Enums\UserStatus;
use App\Modules\Access\Models\User;
use App\Modules\Audit\Models\AuditEntry;
use App\Modules\Partners\Enums\FederalState;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Enums\PartnerType;
use App\Modules\Partners\Enums\SchoolType;
use App\Modules\Partners\Models\Coordination;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerContact;
use App\Modules\Partners\Models\PartnerUser;
use App\Modules\Partners\Services\PartnerAdministration;
use App\Modules\Partners\Services\PartnerImporter;
use App\Modules\Partners\Services\SchoolAccounts;
use App\Modules\Partners\Support\PartnerData;
use App\Support\CsvCell;
use App\Support\Html\RichText;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Modules\Partners\Mail\CoordinationMessageMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Schulen als Partner (Bereich Koordination): Liste, Details, Anlegen, Bearbeiten, Löschen, CSV-Export und -Import. */
class PartnerController extends Controller
{
    private const PER_PAGE = 20;

    private const SORTS = ['name', 'internal_id', 'city', 'school_type', 'federal_state', 'status'];

    private const VIEWS = ['alle', 'partner'];

    public function __construct(
        private readonly PartnerAdministration $partners,
        private readonly PartnerImporter $importer,
    ) {}

    public function index(Request $request): View
    {
        [$query, $filters, $sort, $direction, $view] = $this->filtered($request);

        $paginator = $query->paginate(self::PER_PAGE)->withQueryString();

        $sortLink = fn (string $key): string => $request->fullUrlWithQuery([
            'sort' => $key,
            'direction' => $sort === $key && $direction === 'asc' ? 'desc' : 'asc',
            'page' => null,
        ]);

        $schoolsInView = $this->viewScope(Partner::query()->where('type', PartnerType::School->value), $view);
        $showState = (clone $schoolsInView)->select('attributes')->get()
            ->map(fn (Partner $partner): ?string => $partner->getAttribute('attributes')['federal_state'] ?? null)
            ->filter()->unique()->count() > 1;

        $districtOptions = (clone $schoolsInView)->select('attributes')->get()
            ->map(fn (Partner $partner): ?string => $partner->getAttribute('attributes')['district'] ?? null)
            ->filter()->unique()->sort()->values()->mapWithKeys(fn (string $name): array => [$name => $name])->all();

        $columns = [
            ['key' => 'status', 'label' => 'Status', 'sortable' => true, 'href' => $sortLink('status')],
            ['key' => 'name', 'label' => 'Schule', 'sortable' => true, 'href' => $sortLink('name')],
            ['key' => 'internal_id', 'label' => 'Kennung', 'sortable' => true, 'href' => $sortLink('internal_id')],
            ['key' => 'city', 'label' => 'Ort', 'sortable' => true, 'href' => $sortLink('city')],
            ['key' => 'school_type', 'label' => 'Schulart', 'sortable' => true, 'href' => $sortLink('school_type')],
            ['key' => 'coordination', 'label' => 'Koordination'],
            ...($showState ? [['key' => 'federal_state', 'label' => 'Bundesland', 'sortable' => true, 'href' => $sortLink('federal_state')]] : []),
            ['key' => 'website', 'label' => 'Webseite'],
            ['key' => 'actions', 'label' => 'Aktionen'],
        ];

        $active = collect([
            $filters['q'] !== null ? ['label' => 'Suche: '.$filters['q'], 'href' => $request->fullUrlWithoutQuery(['q', 'page'])] : null,
            ...collect($filters['status'])->map(fn (string $value): array => ['label' => 'Status: '.PartnerStatus::from($value)->label(), 'href' => $this->withoutValue($request, 'status', $value)]),
            ...collect($filters['school_type'])->map(fn (string $value): array => ['label' => 'Schulart: '.SchoolType::from($value)->label(), 'href' => $this->withoutValue($request, 'school_type', $value)]),
            ...collect($filters['district'])->map(fn (string $value): array => ['label' => 'Bezirk: '.$value, 'href' => $this->withoutValue($request, 'district', $value)]),
            $filters['federal_state'] !== null ? ['label' => 'Bundesland: '.FederalState::from($filters['federal_state'])->label(), 'href' => $request->fullUrlWithoutQuery(['federal_state', 'page'])] : null,
        ])->filter()->values()->all();

        $schools = $this->viewScope(Partner::query()->where('type', PartnerType::School->value), $view);

        return view('partners.index', [
            'partners' => $paginator,
            'view' => $view,
            'showState' => $showState,
            'districtOptions' => $districtOptions,
            'tabs' => [
                ['label' => 'Alle Schulen in unseren Bundesländern', 'href' => $request->fullUrlWithQuery(['ansicht' => 'alle', 'page' => null]), 'current' => $view === 'alle'],
                ['label' => 'Partnerschulen (aktuell oder früher)', 'href' => $request->fullUrlWithQuery(['ansicht' => 'partner', 'page' => null]), 'current' => $view === 'partner'],
            ],
            'columns' => $columns,
            'sort' => $sort,
            'direction' => $direction,
            'active' => $active,
            'filters' => $filters,
            'statusOptions' => collect(PartnerStatus::cases())->mapWithKeys(fn (PartnerStatus $case): array => [$case->value => $case->label()])->all(),
            'typeOptions' => SchoolType::options(),
            'stateOptions' => FederalState::options(),
            'stats' => [
                'total' => (clone $schools)->count(),
                'active' => (clone $schools)->where('status', PartnerStatus::Active->value)->count(),
                'pipeline' => (clone $schools)->whereIn('status', PartnerStatus::pipelineValues())->count(),
            ],
            'exportUrl' => route('partners.export', array_filter($filters, fn ($value): bool => $value !== null) + array_filter(['sort' => $sort, 'direction' => $direction, 'ansicht' => $view])),
            'canManage' => Gate::allows('partners.manage'),
        ]);
    }

    public function show(Partner $partner): View
    {
        abort_unless($partner->type === PartnerType::School, 404);

        $partner->load(['createdBy.person', 'updatedBy.person', 'contacts', 'accounts.user']);

        $attributes = $partner->getAttribute('attributes') ?? [];

        return view('partners.show', [
            'partner' => $partner,
            'schoolType' => isset($attributes['school_type']) ? SchoolType::tryFrom($attributes['school_type'])?->label() : null,
            'federalState' => isset($attributes['federal_state']) ? FederalState::tryFrom($attributes['federal_state'])?->label() : null,
            'schoolNumber' => $attributes['school_number'] ?? null,
            'internalId' => $partner->internalId(),
            'contacts' => $partner->contacts,
            'studentCount' => $attributes['student_count'] ?? null,
            'canManage' => Gate::allows('partners.manage'),
            'history' => Gate::allows('audit.view') ? AuditEntry::query()->where('subject_type', 'partner')->where('subject_id', $partner->id)->orderByDesc('occurred_at')->orderByDesc('id')->limit(8)->get() : null,
        ]);
    }

    public function create(): View
    {
        return view('partners.form', $this->formData(null));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);

        $partner = $this->partners->create($data, $this->actor($request));

        return redirect()->route('partners.show', $partner)->with('success', 'Die Schule wurde angelegt.');
    }

    public function edit(Partner $partner): View
    {
        abort_unless($partner->type === PartnerType::School, 404);

        return view('partners.form', $this->formData($partner));
    }

    public function update(Request $request, Partner $partner): RedirectResponse
    {
        abort_unless($partner->type === PartnerType::School, 404);

        $data = $this->validated($request, $partner);

        $this->partners->update($partner, $data, $this->actor($request));

        return redirect()->route('partners.show', $partner)->with('success', 'Die Angaben wurden gespeichert.');
    }

    public function status(Request $request, Partner $partner): RedirectResponse
    {
        abort_unless($partner->type === PartnerType::School, 404);

        $data = $request->validate(['status' => ['required', Rule::enum(PartnerStatus::class)]]);

        $this->partners->changeStatus($partner, PartnerStatus::from($data['status']), $this->actor($request));

        return redirect()->back()->with('success', 'Der Status der Schule wurde geändert.');
    }

    /** Nachricht aus der Schulliste an die Koordination der Schule: Betreff mit Schulname, Antwort an die absendende Person. */
    public function messageCoordination(Request $request, Partner $partner): RedirectResponse
    {
        abort_unless($partner->type === PartnerType::School, 404);

        $data = $request->validate(
            ['topic' => ['required', 'string', 'max:200'], 'body' => ['required', 'string', 'max:5000']],
            ['topic.required' => 'Bitte gib einen Betreff ein.', 'body.required' => 'Bitte schreiben Sie die Nachricht.'],
        );

        $partner->loadMissing('coordination');
        $coordination = $partner->coordination;

        if ($partner->status !== PartnerStatus::Active || $coordination === null || blank($coordination->email)) {
            return redirect()->back()->withErrors(['coordination' => 'An diese Koordination lässt sich zurzeit keine Nachricht senden. Die Schule muss aktiv sein und die Koordination eine E-Mail-Adresse haben.']);
        }

        $sender = $this->actor($request);

        try {
            Mail::to($coordination->email)->send(new CoordinationMessageMail($partner, trim($data['topic']), trim($data['body']), $sender->person?->fullName() ?: $sender->email, $sender->email));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->back()->with('warning', 'Die Nachricht konnte nicht gesendet werden. Bitte versuch es später erneut.');
        }

        return redirect()->back()->with('success', 'Die Nachricht ging an '.$coordination->name.'.');
    }

    public function destroy(Request $request, Partner $partner): RedirectResponse
    {
        abort_unless($partner->type === PartnerType::School, 404);

        if ($partner->accounts()->exists()) {
            return redirect()->route('partners.show', $partner)->with('warning', 'Zu dieser Schule gibt es Konten. Sperren Sie die Konten in der Nutzerverwaltung und setzen Sie den Status der Schule stattdessen auf „Pausiert“ oder „Vergangen“.');
        }

        if (DB::table('seminars')->where('partner_id', $partner->id)->exists()) {
            return redirect()->route('partners.show', $partner)->with('warning', 'Zu dieser Schule gibt es Seminare. Setzen Sie den Status stattdessen auf „Pausiert“ oder „Vergangen“.');
        }

        $this->partners->delete($partner, $this->actor($request));

        return redirect()->route('partners.index')->with('success', 'Die Schule wurde gelöscht.');
    }

    public function export(Request $request): StreamedResponse
    {
        [$query] = $this->filtered($request);

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8-Kennzeichen, damit Excel Umlaute richtig zeigt

            $partners = $query->get();
            $groups = max(2, (int) $partners->map(fn (Partner $partner): int => $partner->contacts->count())->max());

            fputcsv($out, PartnerImporter::header($groups), ';', '"', '\\');

            foreach ($partners as $partner) {
                $attributes = $partner->getAttribute('attributes') ?? [];

                $contactCells = [];

                foreach (range(0, $groups - 1) as $index) {
                    $contact = $partner->contacts->get($index);
                    array_push($contactCells, $contact?->name, $contact?->role, $contact?->email, $contact?->phone);
                }

                fputcsv($out, array_map([CsvCell::class, 'safe'], array_merge([
                    $partner->name,
                    $partner->legal_name,
                    $partner->internalId() ?? '',
                    isset($attributes['school_type']) ? (SchoolType::tryFrom($attributes['school_type'])?->label() ?? $attributes['school_type']) : '',
                    isset($attributes['federal_state']) ? (FederalState::tryFrom($attributes['federal_state'])?->label() ?? $attributes['federal_state']) : '',
                    $attributes['school_number'] ?? '',
                    $partner->street,
                    $partner->house_number,
                    $partner->postal_code,
                    $partner->city,
                    $attributes['district'] ?? '',
                    $partner->email,
                    $partner->phone,
                    $partner->website,
                ], $contactCells, [
                    $partner->coordination?->name ?? '',
                    $attributes['student_count'] ?? '',
                    $partner->status->label(),
                    RichText::toPlain((string) $partner->notes),
                ])), ';', '"', '\\');
            }

            fclose($out);
        }, 'schulen-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Konto für eine Ansprechperson anlegen und einladen (Rolle Schule). */
    public function inviteAccount(Request $request, Partner $partner, PartnerContact $contact): RedirectResponse
    {
        abort_unless($partner->type === PartnerType::School, 404);

        try {
            app(SchoolAccounts::class)->invite($partner, $contact, $this->actor($request));
        } catch (DomainException $exception) {
            return redirect()->route('partners.show', $partner)->withErrors(['account' => $exception->getMessage()]);
        }

        return redirect()->route('partners.show', $partner)->with('success', 'Die Einladung wurde an '.$contact->email.' gesendet.');
    }

    public function resendAccountInvitation(Request $request, Partner $partner, PartnerUser $account): RedirectResponse
    {
        abort_unless($account->partner_id === $partner->id, 404);

        try {
            app(SchoolAccounts::class)->resend($account, $this->actor($request));
        } catch (DomainException $exception) {
            return redirect()->route('partners.show', $partner)->withErrors(['account' => $exception->getMessage()]);
        }

        return redirect()->route('partners.show', $partner)->with('success', 'Die Einladung wurde erneut gesendet.');
    }

    public function toggleAccount(Request $request, Partner $partner, PartnerUser $account): RedirectResponse
    {
        abort_unless($account->partner_id === $partner->id, 404);

        try {
            $account->user->status === UserStatus::Disabled
                ? app(SchoolAccounts::class)->enable($account, $this->actor($request))
                : app(SchoolAccounts::class)->disable($account, $this->actor($request));
        } catch (DomainException $exception) {
            return redirect()->route('partners.show', $partner)->withErrors(['account' => $exception->getMessage()]);
        }

        return redirect()->route('partners.show', $partner)->with('success', $account->user->fresh()->status === UserStatus::Disabled ? 'Das Konto wurde gesperrt.' : 'Das Konto wurde entsperrt.');
    }

    public function importForm(): View
    {
        return view('partners.import');
    }

    public function importTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            foreach (PartnerImporter::template() as $row) {
                fputcsv($out, $row, ';', '"', '\\');
            }

            fclose($out);
        }, 'schulen-vorlage.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'file.required' => 'Bitte wählen Sie eine CSV-Datei.',
            'file.mimes' => 'Erlaubt sind CSV-Dateien.',
            'file.max' => 'Die Datei darf höchstens 2 MB groß sein.',
        ]);

        $result = $this->importer->import((string) file_get_contents((string) $request->file('file')?->getRealPath()), $this->actor($request));

        if ($result['errors'] !== []) {
            return redirect()->route('partners.import')->with('import_errors', array_slice($result['errors'], 0, 50))->with('import_error_count', count($result['errors']));
        }

        return redirect()->route('partners.index')->with('success', "{$result['created']} Schulen importiert".($result['skipped'] > 0 ? ", {$result['skipped']} übersprungen (gibt es schon)." : '.'));
    }

    /**
     * @return array{0: Builder<Partner>, 1: array{q: ?string, status: list<string>, school_type: list<string>, federal_state: ?string, district: list<string>}, 2: string, 3: string, 4: string}
     */
    private function filtered(Request $request): array
    {
        $search = trim((string) $request->query('q', ''));
        $statuses = $this->enumValues($request, 'status', PartnerStatus::class);
        $types = $this->enumValues($request, 'school_type', SchoolType::class);
        $state = FederalState::tryFrom((string) $request->query('federal_state', ''));
        $districts = $this->textValues($request, 'district');
        $sort = in_array($request->query('sort'), self::SORTS, true) ? (string) $request->query('sort') : 'status';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $view = in_array($request->query('ansicht'), self::VIEWS, true) ? (string) $request->query('ansicht') : 'partner';

        $query = $this->viewScope(Partner::query()->with(['contacts', 'coordination'])->where('type', PartnerType::School->value), $view)
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $kennung = PartnerData::parseInternalId($search);

                $builder->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $like)->orWhere('legal_name', 'like', $like)->orWhere('city', 'like', $like)
                    ->orWhere('postal_code', 'like', $like)
                    ->orWhereHas('contacts', fn (Builder $contacts) => $contacts->where('name', 'like', $like))
                    ->orWhere('attributes->school_number', 'like', $like)->orWhere('attributes->district', 'like', $like)
                    ->when($kennung !== null, fn (Builder $id) => $id->orWhere(fn (Builder $exact) => $exact
                        ->where('attributes->federal_state', $kennung['state'])->where('attributes->school_number', $kennung['number']))));
            })
            ->when($statuses !== [], fn (Builder $builder) => $builder->whereIn('status', $statuses))
            ->when($types !== [], fn (Builder $builder) => $builder->whereIn('attributes->school_type', $types))
            ->when($state !== null, fn (Builder $builder) => $builder->where('attributes->federal_state', $state?->value))
            ->when($districts !== [], fn (Builder $builder) => $builder->whereIn('attributes->district', $districts));

        match ($sort) {
            'internal_id' => $query->orderByRaw("JSON_EXTRACT(attributes, '$.federal_state') IS NULL")->orderBy('attributes->federal_state', $direction)->orderBy('attributes->school_number', $direction)->orderBy('name'),
            'city' => $query->orderBy('city', $direction)->orderBy('name'),
            'status' => $query->orderByRaw($this->statusOrderSql().' '.($direction === 'desc' ? 'DESC' : 'ASC'), $this->statusOrderBindings())->orderBy('name'),
            'school_type' => $query->orderBy('attributes->school_type', $direction)->orderBy('name'),
            'federal_state' => $query->orderBy('attributes->federal_state', $direction)->orderBy('name'),
            default => $query->orderBy('name', $direction)->orderBy('id'),
        };

        return [$query, ['q' => $search !== '' ? $search : null, 'status' => array_map(fn (PartnerStatus $case): string => $case->value, $statuses), 'school_type' => array_map(fn (SchoolType $case): string => $case->value, $types), 'federal_state' => $state?->value, 'district' => $districts], $sort, $direction, $view];
    }

    /**
     * Mehrfachauswahl aus der Anfrage (status[]=a&status[]=b; ein einzelner Wert ist weiterhin erlaubt).
     *
     * @template T of \BackedEnum
     *
     * @param  class-string<T>  $enum
     * @return list<T>
     */
    private function enumValues(Request $request, string $key, string $enum): array
    {
        return collect((array) $request->query($key, []))
            ->map(fn ($value): ?\BackedEnum => is_string($value) ? $enum::tryFrom($value) : null)
            ->filter()->unique()->values()->all();
    }

    /** Adresse der aktuellen Liste ohne einen Wert einer Mehrfachauswahl (Filter-Chip); Ansicht, Suche und Sortierung bleiben. */
    private function withoutValue(Request $request, string $key, string $value): string
    {
        $query = $request->query();
        $query[$key] = array_values(array_filter((array) ($query[$key] ?? []), fn ($item): bool => $item !== $value));
        if ($query[$key] === []) {
            unset($query[$key]);
        }
        unset($query['page']);

        return $request->url().($query === [] ? '' : '?'.http_build_query($query));
    }

    /** @return list<string> */
    private function textValues(Request $request, string $key): array
    {
        return collect((array) $request->query($key, []))
            ->map(fn ($value): string => is_string($value) ? trim($value) : '')
            ->filter(fn (string $value): bool => $value !== '')->unique()->values()->all();
    }

    private function viewScope(Builder $query, string $view): Builder
    {
        if ($view === 'partner') {
            return $query->whereIn('status', PartnerStatus::collaboratedValues());
        }

        $states = (array) config('portal.partners.working_states', []);

        return $query->where(fn (Builder $inner) => $states === []
            ? $inner->whereRaw('1 = 0')
            : $inner->whereIn('attributes->federal_state', $states));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Partner $partner): array
    {
        $request->merge(['notes' => RichText::clean($request->input('notes'))]);
        $data = $request->validate(PartnerData::rules(), PartnerData::messages());

        if ($this->partners->exists($data['name'], $data['city'] ?? null, $partner?->id)) {
            throw ValidationException::withMessages(['name' => 'Diese Schule ist an diesem Ort schon erfasst.']);
        }

        if ($this->partners->internalIdExists($data['federal_state'] ?? null, $data['school_number'] ?? null, $partner?->id)) {
            throw ValidationException::withMessages(['school_number' => 'Die interne Kennung '.PartnerData::internalId($data['federal_state'], $data['school_number']).' gehört schon zu einer anderen Schule.']);
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function formData(?Partner $partner): array
    {
        return [
            'partner' => $partner,
            'values' => $partner !== null ? PartnerData::fromPartner($partner) : ['status' => PartnerStatus::Active->value],
            'typeOptions' => SchoolType::options(),
            'stateOptions' => FederalState::options(),
            'statusOptions' => collect(PartnerStatus::cases())->mapWithKeys(fn (PartnerStatus $case): array => [$case->value => $case->label()])->all(),
            'coordinationOptions' => Coordination::query()->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    /** Sortierung nach Status als CASE, damit sie auf MySQL und SQLite gleich läuft (FIELD() gibt es nur bei MySQL). */
    private function statusOrderSql(): string
    {
        $cases = implode(' ', array_map(fn (int $position): string => 'WHEN ? THEN '.$position, array_keys(PartnerStatus::sortOrder())));

        return 'CASE status '.$cases.' ELSE '.count(PartnerStatus::sortOrder()).' END';
    }

    /** @return list<string> */
    private function statusOrderBindings(): array
    {
        return PartnerStatus::sortOrder();
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}
