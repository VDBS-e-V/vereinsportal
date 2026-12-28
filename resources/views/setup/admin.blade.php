@extends('setup.layout')
@section('title', 'Erste Administration')
@section('step', 'admin')
@section('content')
    @if ($exists || $created)
        <x-vdbs.feedback.alert variant="success" style="margin-bottom:var(--space-4)">{{ $created ? 'Das Konto wurde angelegt.' : 'Es gibt bereits eine Administration.' }} Beim ersten Anmelden richten Sie die Zwei-Faktor-Anmeldung ein (Pflicht für diese Rolle).</x-vdbs.feedback.alert>
        <form method="post" action="{{ route('setup.handle') }}">
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="step" value="finish">
            <x-vdbs.actions.button type="submit">Weiter zum Abschluss</x-vdbs.actions.button>
        </form>
    @else
        <p>Dieses Konto verwaltet das Portal (Systemsteuerung, Anbindungen, Rollenvergabe). Weitere Konten legen Sie danach im Portal an.</p>

        @if ($errors !== [])
            <x-vdbs.feedback.alert variant="error" title="Bitte prüfen Sie die Eingaben" style="margin-bottom:var(--space-4)">
                <ul>
                    @foreach ($errors as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-vdbs.feedback.alert>
        @endif

        <form method="post" action="{{ route('setup.handle') }}" autocomplete="off">
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="step" value="admin">
            <input type="hidden" name="create" value="1">

            <x-vdbs.forms.input name="first_name" label="Vorname" :value="$input['first_name'] ?? ''" required autocomplete="off" />
            <x-vdbs.forms.input name="last_name" label="Nachname" :value="$input['last_name'] ?? ''" required autocomplete="off" />
            <x-vdbs.forms.input type="email" name="email" label="E-Mail-Adresse (Anmeldename)" :value="$input['email'] ?? ''" required autocomplete="off" />
            <x-vdbs.forms.input type="date" name="birth_date" label="Geburtsdatum" :value="$input['birth_date'] ?? ''" required />
            <x-vdbs.forms.password name="password" label="Passwort" new required :rules="['Mindestens 12 Zeichen', 'Groß- und Kleinbuchstaben', 'Mindestens eine Ziffer']" />
            <x-vdbs.forms.password name="password_confirmation" label="Passwort wiederholen" new required />

            <x-vdbs.actions.button type="submit" style="margin-top:var(--space-4)">Konto anlegen</x-vdbs.actions.button>
        </form>
    @endif
@endsection
