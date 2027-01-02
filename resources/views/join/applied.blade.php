@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Mitglied werden']];
@endphp

<x-layouts.app title="Antrag eingegangen" width="narrow">
    <x-vdbs.layout.page-header title="Vielen Dank" :breadcrumb="$crumbs" />

    <x-vdbs.feedback.alert variant="success" title="Wir haben dir eine E-Mail gesendet">
        Bitte öffnen Sie dein Postfach und bestätigen Sie deine E-Mail-Adresse. Danach können dich im Portal anmelden. Über deinen Antrag entscheidet der Vorstand; bis dahin steht dir nur dein Konto zur Verfügung.
    </x-vdbs.feedback.alert>

    <section aria-labelledby="resend-heading" style="margin-top:var(--space-8)">
        <h2 id="resend-heading" style="font-size:var(--font-size-h3)">Keine E-Mail erhalten?</h2>
        <p>Prüfen Sie deinen Spam-Ordner oder lassen dich den Link erneut senden.</p>

        <x-vdbs.forms.form :action="route('join.resend')">
            <x-vdbs.forms.bot-guard />
            <x-vdbs.forms.input name="email" label="E-Mail-Adresse" type="email" :required="true" :value="session('join_email')" autocomplete="email" />
            <x-slot:actions><x-vdbs.actions.button type="submit" variant="secondary" icon="send">Link erneut senden</x-vdbs.actions.button></x-slot:actions>
        </x-vdbs.forms.form>
    </section>
</x-layouts.app>
