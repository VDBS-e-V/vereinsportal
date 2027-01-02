<x-account.shell title="Konto löschen" current="deletion">
    @if ($blockers !== [])
        <x-vdbs.feedback.alert variant="warning" title="Das Konto kann zurzeit nicht gelöscht werden">
            @foreach ($blockers as $blocker) {{ $blocker }} @endforeach
        </x-vdbs.feedback.alert>
    @endif

    <x-vdbs.content.prose>
        <h2>Was passiert</h2>
        <ul>
            <li>dein Konto ist sofort gesperrt, alle Sitzungen enden.</li>
            <li>du hast <strong>{{ $graceDays }} Tage</strong> Zeit, die Löschung über den Link in der E-Mail abzubrechen.</li>
            <li>Danach werden dein Name, deine E-Mail-Adresse, deine Anschrift und deine Zugangsdaten unwiderruflich entfernt. deine Rollen enden.</li>
            @if ($hasMembership)
                <li>Eine laufende Mitgliedschaft endet mit der Löschung, ein offener Antrag wird abgelehnt. Hochgeladene Dokumente werden gelöscht.</li>
            @endif
            <li>Daten, die der Verein aus rechtlichen Gründen aufbewahren muss, bleiben ohne Bezug zu deinem Namen erhalten.</li>
        </ul>
        <p>Wenn du später wieder teilnehmen möchten, können dich neu registrieren.</p>
    </x-vdbs.content.prose>

    @if ($blockers === [])
        <x-vdbs.feedback.danger-zone title="Konto löschen" :description="'dein Konto wird gesperrt und nach '.$graceDays.' Tagen endgültig gelöscht, wenn du nicht vorher abbrechen.'" style="margin-top:var(--space-6)">
            <x-vdbs.actions.button variant="danger" icon="trash-2" data-vdbs-dialog-open="delete-account">Konto löschen</x-vdbs.actions.button>
        </x-vdbs.feedback.danger-zone>

        <x-vdbs.overlays.confirm-dialog id="delete-account" title="Konto löschen?" variant="danger" :action="route('account.deletion.request')" :phrase="$phrase" confirm-label="Löschung beantragen">
            <p>dein Konto wird gesperrt und nach {{ $graceDays }} Tagen endgültig gelöscht, wenn du nicht vorher abbrechen.</p>
            <x-slot:fields>
                <x-vdbs.forms.password id="delete-account-password" name="password" label="Passwort" :required="true" />
            </x-slot:fields>
        </x-vdbs.overlays.confirm-dialog>
    @endif
</x-account.shell>
