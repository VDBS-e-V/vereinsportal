@extends('setup.layout')
@section('title', 'Abschluss')
@section('step', 'finish')
@section('content')
    <x-vdbs.feedback.alert :variant="$keys['ok'] ? 'success' : 'error'" style="margin-bottom:var(--space-4)">{{ $keys['message'] }}</x-vdbs.feedback.alert>

    @if ($locked)
        <x-vdbs.feedback.alert variant="success" style="margin-bottom:var(--space-4)">Die Einrichtung ist abgeschlossen und gesperrt. Diese Adresse antwortet ab jetzt nicht mehr.</x-vdbs.feedback.alert>
        <x-vdbs.content.prose>
            <p>Noch zu tun:</p>
            <ol>
                <li>Entfernen Sie <code>SETUP_TOKEN</code> aus der <code>.env</code>.</li>
                <li>Richten Sie beim externen Cron-Dienst (z. B. cron-job.org) den Aufruf <code>{{ url('/cron/') }}/&lt;CRON_KEY&gt;</code> jede Minute ein.</li>
                <li>Melden Sie sich im Portal an und richten Sie die Zwei-Faktor-Anmeldung ein. Prüfen Sie danach die Systemsteuerung (Admins › System).</li>
                <li>Sichern Sie <code>.env</code> und die Dateien <code>storage/oauth-*.key</code> an einem sicheren Ort.</li>
            </ol>
        </x-vdbs.content.prose>
        <x-vdbs.actions.button :href="url('/')" style="margin-top:var(--space-4)">Zum Portal</x-vdbs.actions.button>
    @elseif (! $hasAdmin)
        <x-vdbs.feedback.alert variant="error">Es gibt noch keine Administration. Bitte gehen Sie zurück und legen Sie das Konto an.</x-vdbs.feedback.alert>
    @else
        <x-vdbs.feedback.alert variant="error">Die Sperrdatei <code>storage/app/setup.lock</code> konnte nicht geschrieben werden. Prüfen Sie die Schreibrechte von <code>storage/app</code>. Solange sie fehlt, bleibt die Einrichtung geöffnet: Entfernen Sie <code>SETUP_TOKEN</code> aus der <code>.env</code>, um sie zu schließen.</x-vdbs.feedback.alert>
    @endif
@endsection
