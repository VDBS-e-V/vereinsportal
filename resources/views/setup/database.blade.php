@extends('setup.layout')
@section('title', 'Datenbank')
@section('step', 'database')
@section('content')
    @if ($result === null)
        <p>Dieser Schritt legt alle Tabellen an und trägt die Rollen ein. Er löscht nichts und lässt sich wiederholen. Legen Sie vorher eine Sicherung an, wenn die Datenbank schon Daten enthält.</p>
        <form method="post" action="{{ route('setup.handle') }}">
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="step" value="database">
            <input type="hidden" name="run" value="1">
            <x-vdbs.actions.button type="submit">Datenbank jetzt anlegen</x-vdbs.actions.button>
        </form>
    @else
        <x-vdbs.feedback.alert :variant="$result['ok'] ? 'success' : 'error'" style="margin-bottom:var(--space-4)">{{ $result['ok'] ? 'Die Datenbank ist auf dem Stand.' : 'Es gab einen Fehler.' }}</x-vdbs.feedback.alert>
        <x-vdbs.content.prose style="margin-bottom:var(--space-4)"><pre>{{ $result['output'] }}</pre></x-vdbs.content.prose>
        <form method="post" action="{{ route('setup.handle') }}">
            <input type="hidden" name="token" value="{{ $token }}">
            @if ($result['ok'])
                <input type="hidden" name="step" value="admin">
                <x-vdbs.actions.button type="submit">Weiter zur Administration</x-vdbs.actions.button>
            @else
                <input type="hidden" name="step" value="database">
                <input type="hidden" name="run" value="1">
                <x-vdbs.actions.button type="submit">Erneut versuchen</x-vdbs.actions.button>
            @endif
        </form>
    @endif
@endsection
