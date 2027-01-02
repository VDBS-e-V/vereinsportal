@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Koordination'], ['label' => 'Schulen']];
    $total = $partners->total();
    $count = $total === 1 ? '1 Schule' : $total.' Schulen';
    $seminarsAllowed = \Illuminate\Support\Facades\Gate::allows('seminars.manage');
@endphp

<x-layouts.app title="Schulen" width="wide">
    <x-vdbs.layout.page-header title="Schulen" :breadcrumb="$crumbs">
        <x-slot:actions>
            <x-vdbs.actions.button variant="secondary" :href="$exportUrl" icon="download">Als CSV exportieren</x-vdbs.actions.button>
            @if ($canManage)
                <x-vdbs.actions.button variant="secondary" :href="route('partners.import')" icon="upload">CSV importieren</x-vdbs.actions.button>
                <x-vdbs.actions.button :href="route('partners.create')" icon="plus">Schule anlegen</x-vdbs.actions.button>
            @endif
        </x-slot:actions>
    </x-vdbs.layout.page-header>

    <x-vdbs.layout.grid :columns="3" style="margin-bottom:var(--space-6)">
        <x-vdbs.data.stat label="Schulen" value="{{ $stats['total'] }}" icon="school" />
        <x-vdbs.data.stat label="Aktiv" value="{{ $stats['active'] }}" icon="check" tone="success" />
        <x-vdbs.data.stat label="In Anbahnung" value="{{ $stats['pipeline'] }}" icon="clock" />
    </x-vdbs.layout.grid>

    <x-vdbs.navigation.tab-nav label="Ansicht" :items="$tabs" style="margin-bottom:var(--space-4)" />

    <x-vdbs.data.toolbar class="vdbs-toolbar--line" label="Schulen filtern" :count="$count" :active="$active" :reset-href="route('partners.index')" search-placeholder="Name, Kennung, Ort">
        <x-vdbs.forms.multi-select name="status" label="Status" :optional="true" placeholder="Alle" :options="$statusOptions" :value="$filters['status']" />
        <x-vdbs.forms.multi-select name="school_type" label="Schulart" :optional="true" placeholder="Alle" :options="$typeOptions" :value="$filters['school_type']" />
        @if ($showState)
            <x-vdbs.forms.select name="federal_state" label="Bundesland" placeholder="Alle" :options="$stateOptions" :value="$filters['federal_state']" />
        @endif
        @if ($districtOptions !== [])
            <x-vdbs.forms.multi-select name="district" label="Bezirk" :optional="true" :searchable="true" placeholder="Alle" :options="$districtOptions" :value="$filters['district']" />
        @endif
        {{-- Die Ansicht gehört zur Suche: ohne dieses Feld springt die Liste beim Filtern zurück auf die Partnerschulen. --}}
        <input type="hidden" name="ansicht" value="{{ $view }}">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
    </x-vdbs.data.toolbar>

    @if ($partners->isEmpty())
        <x-vdbs.feedback.empty-state title="Keine Schulen gefunden" icon="school">
            <p>@if ($stats['total'] === 0) Es sind noch keine Schulen erfasst. Leg eine Schule an oder importieren Sie eine CSV-Datei. @else Zu den gewählten Filtern gibt es keine Schulen. Prüfen Sie die Schreibweise oder entferne Filter. @endif</p>
            <x-slot:actions><x-vdbs.actions.button variant="secondary" :href="route('partners.index')">Filter zurücksetzen</x-vdbs.actions.button></x-slot:actions>
        </x-vdbs.feedback.empty-state>
    @else
        <x-vdbs.data.table caption="Schulen" :columns="$columns" :sort="$sort" :direction="$direction">
            @foreach ($partners as $row)
                @php
                    $attributes = $row->getAttribute('attributes') ?? [];
                    $type = isset($attributes['school_type']) ? \App\Modules\Partners\Enums\SchoolType::tryFrom($attributes['school_type'])?->label() : null;
                    $state = isset($attributes['federal_state']) ? \App\Modules\Partners\Enums\FederalState::tryFrom($attributes['federal_state'])?->label() : null;
                    $cityLine = trim(($row->postal_code ?? '').' '.($row->city ?? '')) ?: null;
                    $streetLine = trim(($row->street ?? '').' '.($row->house_number ?? '')) ?: null;
                    $fullAddress = implode(', ', array_filter([$streetLine, $cityLine]));
                    $site = $row->website ? preg_replace('#^https?://(www\.)?#', '', rtrim($row->website, '/')) : null;
                @endphp
                <tr class="vdbs-table__row--link">
                    <td>
                        <button type="button" style="background:none;border:0;padding:0;cursor:pointer;" data-vdbs-dialog-open="status-{{ $row->id }}" aria-label="Status von {{ $row->name }} ändern">
                            <x-vdbs.data.badge :tone="$row->status->tone()">{{ $row->status->label() }}</x-vdbs.data.badge>
                        </button>
                    </td>
                    <td><a class="vdbs-table__row-link" href="{{ route('partners.show', $row) }}">{{ $row->name }}</a></td>
                    <td>{{ $row->internalId() ?? '–' }}</td>
                    <td style="white-space:nowrap">
                        @if ($fullAddress !== '')
                            <x-vdbs.data.copy-text :text="$cityLine ?? $fullAddress" :copy="$fullAddress" />
                        @else
                            –
                        @endif
                    </td>
                    <td style="white-space:nowrap">{{ $type ?? '–' }}</td>
                    <td>
                        @if ($row->coordination)
                            @if ($canManage && $row->status === \App\Modules\Partners\Enums\PartnerStatus::Active)
                                <button type="button" style="background:none;border:0;padding:0;cursor:pointer;font:inherit;font-size:var(--font-size-small);color:var(--text-link);text-align:left;" data-vdbs-dialog-open="coord-mail-{{ $row->id }}" aria-label="Der Koordination schreiben: {{ $row->coordination->name }}">{{ $row->coordination->name }}</button>
                            @else
                                {{ $row->coordination->name }}
                            @endif
                        @endif
                    </td>
                    @if ($showState)
                        <td>{{ $state ?? '–' }}</td>
                    @endif
                    <td>
                        @if ($site)
                            <a href="{{ $row->website }}" rel="noopener noreferrer" target="_blank" title="{{ $site }}">{{ \Illuminate\Support\Str::limit($site, 24) }}</a>
                        @else
                            –
                        @endif
                    </td>
                    <td style="white-space:nowrap">
                        <div class="vdbs-btn-group vdbs-btn-group--nowrap" style="gap:0;">
                            <x-vdbs.actions.button variant="text" size="s" icon="eye" label="Ansicht" :href="route('partners.show', $row)" />
                            @if ($canManage)
                                <x-vdbs.actions.button variant="text" size="s" icon="pencil" label="Bearbeiten" :href="route('partners.edit', $row)" />
                            @endif
                            @if ($seminarsAllowed)
                                <x-vdbs.actions.button variant="text" size="s" icon="graduation-cap" label="Seminar planen" :href="route('seminars.create', ['schule' => $row->id])" />
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-vdbs.data.table>

        @foreach ($partners as $row)
            <x-vdbs.overlays.confirm-dialog :id="'status-'.$row->id" title="Status ändern" :action="route('partners.status', $row)" method="patch" confirm-label="Speichern">
                <p style="margin:0 0 var(--space-4);">{{ $row->name }}<br>
                    <span style="color:var(--text-muted);">{{ implode(', ', array_filter([trim(($row->street ?? '').' '.($row->house_number ?? '')) ?: null, trim(($row->postal_code ?? '').' '.($row->city ?? '')) ?: null])) }}</span>
                </p>
                <x-slot:fields>
                    <x-vdbs.forms.select name="status" label="Status" :options="$statusOptions" :value="$row->status->value" />
                </x-slot:fields>
            </x-vdbs.overlays.confirm-dialog>
        @endforeach

        @if ($canManage)
            @foreach ($partners as $row)
                @if ($row->status === \App\Modules\Partners\Enums\PartnerStatus::Active && $row->coordination)
                    @include('partners._coordination-message', ['partner' => $row, 'id' => 'coord-mail-'.$row->id])
                @endif
            @endforeach
        @endif

        <div style="margin-top:var(--space-4)"><x-vdbs.navigation.pagination :paginator="$partners" /></div>
    @endif
</x-layouts.app>
