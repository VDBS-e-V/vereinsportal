<x-account.shell title="Rollen & Bereiche" current="roles" lead="Ihre Rollen im Portal und die Bereiche, die Ihnen offenstehen. Änderungen laufen über den Vorstand oder die Geschäftsstelle. Die Mitgliedschaft im Verein finden Sie im Bereich Mitglieder.">
    <section aria-labelledby="roles-heading">
        <h2 id="roles-heading" style="font-size:var(--font-size-h3)">Rollen</h2>

        @php $current = $assignments->filter(fn ($assignment) => $assignment->starts_at <= now() && ($assignment->ends_at === null || $assignment->ends_at > now())); @endphp

        @if ($current->isEmpty())
            <x-vdbs.feedback.empty-state size="s" title="Keine Rolle" icon="users"><p>Sie haben zurzeit keine Rolle.</p></x-vdbs.feedback.empty-state>
        @else
            <x-vdbs.data.table caption="Rollen" :columns="[['key' => 'role', 'label' => 'Rolle'], ['key' => 'since', 'label' => 'Seit'], ['key' => 'until', 'label' => 'Bis']]">
                @foreach ($current as $assignment)
                    <tr>
                        <td>{{ \App\Modules\AccessGovernance\Enums\RoleKey::tryFrom($assignment->role?->key ?? '')?->label() ?? $assignment->role?->key }}</td>
                        <td>{{ $assignment->starts_at->format('d.m.Y') }}</td>
                        <td>{{ $assignment->ends_at?->format('d.m.Y') ?? 'unbefristet' }}</td>
                    </tr>
                @endforeach
            </x-vdbs.data.table>
        @endif
    </section>

    <section aria-labelledby="areas-heading" style="margin-top:var(--space-8)">
        <h2 id="areas-heading" style="font-size:var(--font-size-h3)">Bereiche</h2>
        @php $areas = \App\Support\PortalNavigation::visibleAreas($user); @endphp

        @if ($areas === [])
            <x-vdbs.feedback.empty-state size="s" title="Keine Bereiche" icon="lock"><p>Für Sie sind keine Bereiche freigeschaltet.</p></x-vdbs.feedback.empty-state>
        @else
            <x-vdbs.data.chip-list label="Bereiche">
                @foreach ($areas as $area)
                    <x-vdbs.data.chip :label="$area->label()" :href="\App\Support\PortalNavigation::home($area)" />
                @endforeach
            </x-vdbs.data.chip-list>
        @endif
    </section>
</x-account.shell>
