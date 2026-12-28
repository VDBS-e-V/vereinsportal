@php($crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Mitarbeitende']])
<x-layouts.app title="Mitarbeitende" width="wide">
    <x-vdbs.layout.page-header title="Bereich Mitarbeitende" lead="Willkommen, {{ $name }}. Hier finden Sie Ihre Anträge und den Weg zu den Systemen des Vereins." :breadcrumb="$crumbs" />

    @include('portal._tasks', ['area' => \App\Support\PortalAreas::Mitarbeitende])


    <section aria-labelledby="roles-heading">
        <h2 id="roles-heading" style="font-size:var(--font-size-h3)">Ihre Rollen</h2>
        <ul>
            @foreach ($roles as $role)
                <li>{{ $role }}</li>
            @endforeach
        </ul>
    </section>

    <section aria-labelledby="systems-heading" style="margin-top:var(--space-6)">
        <h2 id="systems-heading" style="font-size:var(--font-size-h3)">Systeme des Vereins</h2>
        @if ($nextcloud !== '')
            <p><x-vdbs.actions.button :href="$nextcloud" icon="external-link" target="_blank" rel="noopener">Nextcloud öffnen</x-vdbs.actions.button></p>
            <p class="vdbs-hint">Sie melden sich dort mit Ihrem Portalkonto an.</p>
        @else
            <p>Der Link zu Nextcloud ist noch nicht hinterlegt. Die Administration trägt ihn unter <code>PORTAL_NEXTCLOUD_URL</code> ein.</p>
        @endif
    </section>

    <section aria-labelledby="forms-heading" style="margin-top:var(--space-6)">
        <h2 id="forms-heading" style="font-size:var(--font-size-h3)">Anträge</h2>
        @if ($formsTotalCount === null)
            <x-vdbs.feedback.empty-state title="Keine Berechtigung für Anträge" icon="file-text">
                <p>Für Ihr Konto sind keine Anträge an die Geschäftsstelle freigeschaltet.</p>
            </x-vdbs.feedback.empty-state>
        @elseif ($formsTotalCount === 0)
            <x-vdbs.feedback.empty-state title="Noch keine Anträge" icon="file-text">
                <p>Kostenrückerstattung, Fahrtkosten und Bestellungen stellen Sie auf der Seite „Anträge“.</p>
                <x-slot:actions><x-vdbs.actions.button :href="route('employee-forms.index')" icon="plus">Anträge öffnen</x-vdbs.actions.button></x-slot:actions>
            </x-vdbs.feedback.empty-state>
        @else
            <x-vdbs.data.stat label="Offene Anträge" :value="$formsOpenCount" :hint="$formsTotalCount.' Anträge insgesamt'" icon="file-text" :tone="$formsOpenCount > 0 ? 'warning' : 'success'" :href="route('employee-forms.index')" />
        @endif
    </section>
</x-layouts.app>
