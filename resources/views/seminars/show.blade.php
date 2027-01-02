@php
    $currentTab = collect($tabs)->firstWhere('current', true)['label'] ?? null;
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Koordination'], ['label' => 'Seminare', 'href' => route('seminars.index')]];
    if ($page === 'uebersicht') {
        $crumbs[] = ['label' => $seminar->title];
    } else {
        $crumbs[] = ['label' => $seminar->title, 'href' => route('seminars.show', $seminar)];
        $crumbs[] = ['label' => $currentTab];
    }
    $statusChoices = collect($nextStatuses)->mapWithKeys(fn ($case): array => [$case->value => $case->label()])->all();
    $deletable = in_array($seminar->status, [\App\Modules\Seminars\Enums\SeminarStatus::Request, \App\Modules\Seminars\Enums\SeminarStatus::Cancelled], true);
    $person = fn ($user) => $user ? ($user->person?->fullName() ?: $user->email) : null;
    $eventText = function ($event): string {
        $data = $event->data ?? [];

        return match ($event->type) {
            \App\Modules\Seminars\Enums\SeminarEventType::StatusChanged => (\App\Modules\Seminars\Enums\SeminarStatus::tryFrom($data['von'] ?? '')?->label() ?? '').' → '.(\App\Modules\Seminars\Enums\SeminarStatus::tryFrom($data['nach'] ?? '')?->label() ?? '').($event->comment ? ': '.$event->comment : ''),
            \App\Modules\Seminars\Enums\SeminarEventType::SessionAdded, \App\Modules\Seminars\Enums\SeminarEventType::SessionRemoved => (string) ($data['termin'] ?? ''),
            \App\Modules\Seminars\Enums\SeminarEventType::Updated => 'Geändert: '.implode(', ', $data['felder'] ?? []),
            default => (string) $event->comment,
        };
    };
@endphp

<x-layouts.app :title="$seminar->title" width="wide">
    <x-vdbs.layout.page-header :title="$seminar->title" :breadcrumb="$crumbs" eyebrow="{{ $seminar->type->label() }}">
        <x-slot:meta>@if ($seminar->number)<x-vdbs.data.badge tone="neutral">{{ $seminar->number }}</x-vdbs.data.badge> @endif<x-vdbs.data.badge :tone="$seminar->status->tone()">{{ $seminar->status->label() }}</x-vdbs.data.badge></x-slot:meta>

        @if ($canManage)
            <x-slot:actions>
                @if ($statusChoices !== [])
                    <x-vdbs.actions.button icon="refresh-cw" data-vdbs-dialog-open="change-status">Status ändern</x-vdbs.actions.button>
                @endif
                <x-vdbs.actions.button variant="secondary" :href="route('seminars.edit', $seminar)" icon="pencil">Bearbeiten</x-vdbs.actions.button>
                @can('mailings.team')
                    <x-vdbs.actions.button variant="secondary" :href="route('mailings.team.create', ['seminar' => $seminar->id])" icon="mail">Teamende anschreiben</x-vdbs.actions.button>
                @endcan
                @if ($deletable)
                    <x-vdbs.actions.button variant="danger" icon="trash-2" data-vdbs-dialog-open="delete-seminar">Löschen</x-vdbs.actions.button>
                @endif
            </x-slot:actions>
        @endif
    </x-vdbs.layout.page-header>

    <x-vdbs.navigation.tab-nav :items="$tabs" label="Seiten des Seminars" style="margin-bottom:var(--space-6)" />

    <x-vdbs.forms.error-summary />

    @include('seminars.pages.'.$page)

    @if ($canManage)
        @if ($statusChoices !== [])
            <x-vdbs.overlays.confirm-dialog id="change-status" title="Status ändern?" :action="route('seminars.status', $seminar)" confirm-label="Status ändern">
                <p>Der Wechsel steht im Verlauf. Für „Terminiert“ und „Bestätigt“ braucht das Seminar einen Termin, für „Bestätigt“ zusätzlich das Honorar.</p>
                <x-slot:fields>
                    <x-vdbs.forms.select id="status-new" name="status" label="Neuer Status" :required="true" :options="$statusChoices" />
                    <x-vdbs.forms.textarea id="status-comment" name="comment" label="Notiz" :optional="true" maxlength="500" :rows="2" />
                </x-slot:fields>
            </x-vdbs.overlays.confirm-dialog>
        @endif

        @if ($deletable)
            <x-vdbs.overlays.confirm-dialog id="delete-seminar" title="Seminar löschen?" variant="danger" :action="route('seminars.destroy', $seminar)" method="delete" confirm-label="Seminar löschen">
                <p>Das Seminar <strong>{{ $seminar->title }}</strong> wird mit Terminen, Verlauf und Honorar dauerhaft gelöscht.</p>
            </x-vdbs.overlays.confirm-dialog>
        @endif
    @endif
</x-layouts.app>
