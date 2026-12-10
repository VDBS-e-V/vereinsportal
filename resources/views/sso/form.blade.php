@php
    $editing = $client !== null;
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Admins'], ['label' => 'Anbindungen', 'href' => route('admin.oauth.index')], ['label' => $editing ? $client->name : 'Neue Anbindung']];
    $roles = old('roles', $setting?->allowed_roles ?? $defaultRoles);
@endphp
<x-layouts.app :title="$editing ? 'Anbindung bearbeiten' : 'Neue Anbindung'" width="medium">
    <x-vdbs.layout.page-header :title="$editing ? 'Anbindung bearbeiten' : 'Neue Anbindung'" lead="Nach dem Speichern sehen Sie Client-ID und Geheimnis einmalig. Tragen Sie beides im anderen System ein." :breadcrumb="$crumbs" />

    <x-vdbs.forms.form :action="$editing ? route('admin.oauth.update', $client->getKey()) : route('admin.oauth.store')" :method="$editing ? 'put' : 'post'" :files="true">
        @error('form') <x-vdbs.feedback.alert variant="error">{{ $message }}</x-vdbs.feedback.alert> @enderror
        <x-vdbs.forms.form-section title="Das System">
            <x-vdbs.forms.input name="name" label="Name" :required="true" maxlength="100" :value="$client?->name" hint="z. B. Nextcloud oder Moodle" />
            <x-vdbs.forms.textarea name="redirect_uris" label="Umleitungsadressen (eine pro Zeile)" :required="true" :rows="3" :value="$client ? implode(PHP_EOL, $client->redirect_uris) : null" hint="Die Adresse, zu der das andere System nach der Anmeldung zurückkehrt. Nur https://, ohne Platzhalter." />
            <x-vdbs.forms.textarea name="description" label="Beschreibung" :optional="true" :rows="2" maxlength="1000" :value="$setting?->description" />
            <x-vdbs.forms.textarea name="purpose" label="Wofür nutzt das System die Daten?" :optional="true" :rows="3" maxlength="2000" :value="$setting?->purpose" />
            <x-vdbs.forms.input name="privacy_url" label="Datenschutzinformationen des Systems" type="url" :optional="true" maxlength="255" :value="$setting?->privacy_url" hint="Adresse der Datenschutzerklärung (https://)." />
            <x-vdbs.forms.file name="logo" label="Logo des Systems" :optional="true" accept=".png,.jpg,.jpeg,.webp" hint="PNG, JPEG oder WebP, höchstens 512 KB und 2048 × 2048 Pixel." />
            @if ($editing && filled($setting?->logo_path))
                @unless ($client->revoked)
                    <p><img src="{{ route('oidc.logo', $client->getKey()) }}" alt="Aktuelles Logo" height="48"></p>
                @endunless
                <x-vdbs.forms.checkbox name="remove_logo" label="Logo entfernen" />
            @endif
            <x-vdbs.forms.input name="contact" label="Ansprechperson beim System" :optional="true" maxlength="190" :value="$setting?->contact" />
        </x-vdbs.forms.form-section>
        <x-vdbs.forms.form-section title="Wer darf sich anmelden?">
            <x-vdbs.forms.checkbox-group name="roles" legend="Rollen" :required="true" :options="$roleOptions" :value="$roles" hint="Mehrfachauswahl. Wer keine dieser Rollen hat, kommt nicht hinein." />
        </x-vdbs.forms.form-section>
        <x-vdbs.forms.form-section title="Technik">
            @unless ($editing)
                <x-vdbs.forms.checkbox name="confidential" label="Vertraulicher Client (mit Geheimnis)" :checked="true" hint="Für Nextcloud und Moodle richtig. Nur Apps ohne eigenen Server brauchen die öffentliche Art." />
            @endunless
            <x-vdbs.forms.input name="frontchannel_logout_uri" label="Externe Abmelde-Adresse" type="url" :optional="true" maxlength="255" :value="$setting?->frontchannel_logout_uri" hint="Optional. Muss dieselbe Herkunft wie eine Umleitungsadresse haben. Der Browser ruft sie bei ausgewählter Abmeldung auf." />
            <x-vdbs.forms.checkbox name="show_consent" label="Zustimmungsseite anzeigen" :checked="old('show_consent', $setting?->show_consent ?? true)" hint="Für Systeme des Vereins können Sie die Seite abschalten." />
        </x-vdbs.forms.form-section>
        <x-slot:actions><x-vdbs.actions.button type="submit" icon="check">Speichern</x-vdbs.actions.button></x-slot:actions>
    </x-vdbs.forms.form>
</x-layouts.app>
