@extends('setup.layout')
@section('title', 'Token')
@section('content')
    <p>Diese Seite richtet das Portal ein. Geben Sie den Einmal-Token ein, den Sie in der <code>.env</code> als <code>SETUP_TOKEN</code> eingetragen haben.</p>

    @if ($error)
        <x-vdbs.feedback.alert variant="error" style="margin-bottom:var(--space-4)">{{ $error }}</x-vdbs.feedback.alert>
    @endif

    <form method="post" action="{{ route('setup.handle') }}" autocomplete="off">
        <input type="hidden" name="step" value="check">
        <x-vdbs.forms.password name="token" label="Token" required />

        <x-vdbs.actions.button type="submit" style="margin-top:var(--space-4)">Weiter</x-vdbs.actions.button>
    </form>
@endsection
