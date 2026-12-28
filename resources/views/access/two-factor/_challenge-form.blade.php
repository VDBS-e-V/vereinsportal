<h1>Sicherheitscode eingeben</h1>

@if ($method === 'totp')
    <p>Öffnen Sie Ihre Authenticator-App und geben Sie den aktuellen sechsstelligen Code für das VDBS-Portal ein.</p>
@elseif ($method === 'email')
    <p>Wir haben einen sechsstelligen Code an <strong>{{ $email }}</strong> gesendet. Er ist zehn Minuten gültig.</p>
@else
    <p>Geben Sie einen Ihrer Wiederherstellungscodes ein. Jeder Code gilt nur einmal.</p>
@endif

<x-vdbs.forms.form :action="route('two-factor.verify')">
    <input type="hidden" name="method" value="{{ $method }}">

    @if ($method === 'recovery')
        <x-vdbs.forms.input name="otp" :label="$titles[$method]" hint="Zum Beispiel ABCDE-FGHJK" :required="true" autocomplete="off" autofocus />
    @else
        <x-vdbs.forms.code name="otp" label="Sicherheitscode (Zwei-Faktor-Code)" autofocus />
    @endif

    <x-slot:actions>
        <x-vdbs.actions.button type="submit" :full="true" size="l">Bestätigen</x-vdbs.actions.button>
    </x-slot:actions>
</x-vdbs.forms.form>

@if ($method === 'email')
    <form method="post" action="{{ route('two-factor.resend') }}" style="margin-top:var(--space-4)">
        @csrf
        <x-vdbs.actions.button type="submit" variant="text" icon="send">Code erneut senden</x-vdbs.actions.button>
        @if ($resendIn > 0)
            <p style="margin:var(--space-1) 0 0;color:var(--text-muted);font-size:var(--font-size-small)">Ein neuer Code ist in {{ $resendIn }} Sekunden möglich.</p>
        @endif
    </form>
@endif

@if ($others->isNotEmpty())
    <h2 style="margin-top:var(--space-6)">Anderen Weg wählen</h2>
    <x-vdbs.actions.button-group label="Anderen Anmeldeweg wählen">
        @foreach ($others as [$label, $url])
            <x-vdbs.actions.button variant="text" :href="$url">{{ $label }}</x-vdbs.actions.button>
        @endforeach
    </x-vdbs.actions.button-group>
@endif

<p style="margin-top:var(--space-6)"><x-vdbs.actions.button variant="text" :href="route('login')" icon="arrow-left">Zurück zur Anmeldung</x-vdbs.actions.button></p>
