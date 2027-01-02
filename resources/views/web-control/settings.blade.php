@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Admins', 'href' => route('admins.home')], ['label' => 'Web Controll', 'href' => route('web-control.headers.index')], ['label' => 'Einstellungen']];
@endphp

<x-layouts.app title="Einstellungen" width="wide">
    <x-vdbs.layout.page-header title="Einstellungen" :breadcrumb="$crumbs" />

    <x-vdbs.forms.error-summary />

    <section aria-labelledby="maintenance-title" style="margin-top:var(--space-6)">
        <h2 id="maintenance-title" style="font-size:var(--font-size-h3)">Wartungsmodus</h2>
        @if ($maintenanceActive)
            <x-vdbs.feedback.alert variant="warning">Der Wartungsmodus ist eingeschaltet. Nur die Administration kann sich anmelden und das Portal nutzen.</x-vdbs.feedback.alert>
        @endif
        <p>Während der Wartung sehen alle anderen Personen den Hinweis unten. Die Administration ist davon nicht betroffen.</p>

        <x-vdbs.forms.form :action="route('web-control.settings.maintenance')" method="put" :summary="false">
            <x-vdbs.forms.checkbox name="active" label="Wartungsmodus einschalten" :checked="$maintenanceActive" />
            <x-vdbs.forms.textarea name="message" label="Hinweis für alle anderen" :rows="3" :rich="false" maxlength="500" :value="$maintenanceMessage" hint="Leer lassen für den Standardtext: {{ $defaultMaintenanceMessage }}" />
            <x-slot:actions>
                <x-vdbs.actions.button type="submit" icon="save">Speichern</x-vdbs.actions.button>
            </x-slot:actions>
        </x-vdbs.forms.form>
    </section>

    <section aria-labelledby="login-locks-title" style="margin-top:var(--space-8)">
        <h2 id="login-locks-title" style="font-size:var(--font-size-h3)">Anmeldesperren für Rollen</h2>
        <p>Personen mit einer gesperrten Rolle können sich nicht anmelden und verlieren ihre laufende Sitzung. Die Administration kann nicht gesperrt werden.</p>

        <x-vdbs.forms.form :action="route('web-control.settings.login-locks')" method="put" :summary="false">
            <x-vdbs.forms.checkbox-group name="roles" legend="Gesperrte Rollen" :options="$roles" :value="$lockedRoles" />
            <x-slot:actions>
                <x-vdbs.actions.button type="submit" icon="save">Sperren speichern</x-vdbs.actions.button>
            </x-slot:actions>
        </x-vdbs.forms.form>
    </section>

    @foreach ($groups as $group => $rows)
        <section aria-labelledby="settings-{{ \Illuminate\Support\Str::slug($group) }}" style="margin-top:var(--space-8)">
            <h2 id="settings-{{ \Illuminate\Support\Str::slug($group) }}" style="font-size:var(--font-size-h3)">{{ $group }}</h2>
            <x-vdbs.data.table :caption="$group" :columns="[['key' => 'label', 'label' => 'Einstellung'], ['key' => 'value', 'label' => 'Wert'], ['key' => 'key', 'label' => 'Schlüssel in der .env']]">
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td>{{ $row['value'] }}</td>
                        <td>{{ $row['key'] ?? 'in config/portal.php' }}</td>
                    </tr>
                @endforeach
            </x-vdbs.data.table>
        </section>
    @endforeach
    <p style="margin-top:var(--space-3)">Diese Werte werden in der Datei .env auf dem Server geändert; danach unter Admins → System → Aufgaben „Konfiguration leeren“ ausführen.</p>

    <section aria-labelledby="testmail-title" style="margin-top:var(--space-8)">
        <h2 id="testmail-title" style="font-size:var(--font-size-h3)">Testmail senden</h2>
        <p>Prüft den E-Mail-Versand mit den oben genannten Einstellungen.</p>
        @if (in_array($mailer, ['log', 'array'], true))
            <x-vdbs.feedback.alert variant="warning">Der Treiber „{{ $mailer }}“ stellt nichts zu: Die Mail erscheint nur im Fehlerprotokoll.</x-vdbs.feedback.alert>
        @endif

        <x-vdbs.forms.form :action="route('web-control.settings.test-mail')" method="post" :summary="false">
            <x-vdbs.forms.input name="to" type="email" label="Empfänger" :required="true" maxlength="190" :value="$ownEmail" autocomplete="email" />
            <x-slot:actions>
                <x-vdbs.actions.button type="submit" icon="mail">Testmail senden</x-vdbs.actions.button>
            </x-slot:actions>
        </x-vdbs.forms.form>
    </section>
</x-layouts.app>
