@extends('setup.layout')
@section('title', 'Schlüssel')
@section('step', 'key')
@section('content')
    @if ($has)
        <x-vdbs.feedback.alert variant="success" style="margin-bottom:var(--space-4)">Der Schlüssel (APP_KEY) ist gesetzt.</x-vdbs.feedback.alert>
        <form method="post" action="{{ route('setup.handle') }}">
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="step" value="database">
            <x-vdbs.actions.button type="submit">Weiter zur Datenbank</x-vdbs.actions.button>
        </form>
    @else
        <p>In der <code>.env</code> fehlt der Anwendungsschlüssel. Er verschlüsselt Sitzungen und gespeicherte Geheimnisse. Tragen Sie diese Zeile in die <code>.env</code> ein, speichern Sie die Datei per FTP und klicken Sie auf „Erneut prüfen“:</p>
        <x-vdbs.content.prose style="margin-bottom:var(--space-4)"><pre>APP_KEY={{ $newKey }}</pre></x-vdbs.content.prose>
        <p><strong>Wichtig:</strong> Bewahren Sie den Schlüssel sicher auf (er gehört zur Datensicherung). Geht er verloren, sind verschlüsselte Daten nicht mehr lesbar. Wird ein anderer Schlüssel eingetragen als der angezeigte, ist das ebenfalls in Ordnung.</p>
        <form method="post" action="{{ route('setup.handle') }}">
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="step" value="key">
            <x-vdbs.actions.button type="submit">Erneut prüfen</x-vdbs.actions.button>
        </form>
    @endif
@endsection
