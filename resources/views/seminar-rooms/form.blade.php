@php
    $editing = $room !== null;
    $heading = $editing ? 'Raum bearbeiten' : 'Raum anlegen';
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Koordination'], ['label' => 'Seminare', 'href' => route('seminars.overview')], ['label' => 'Räume', 'href' => route('seminar-rooms.index')], ['label' => $editing ? $room->name : 'Anlegen']];
@endphp

<x-layouts.app :title="$heading" width="medium">
    <x-vdbs.layout.page-header :title="$heading" lead="Ein Ort außerhalb der Schulen, den Seminartermine nutzen. Inaktive Räume stehen bei neuen Terminen nicht mehr zur Auswahl." :breadcrumb="$crumbs" />

    <x-vdbs.forms.error-summary />

    <x-vdbs.forms.form :action="$editing ? route('seminar-rooms.update', $room) : route('seminar-rooms.store')" :method="$editing ? 'put' : 'post'" :summary="false">
        <x-vdbs.forms.form-section title="Ort">
            <x-vdbs.forms.input name="name" label="Name des Ortes" :required="true" maxlength="200" :value="$values['name'] ?? null" hint="z. B. Aula Süd, Tagungsraum Mitte, Haus der Jugend" />
            <x-vdbs.forms.input name="street" label="Straße und Hausnummer" :optional="true" maxlength="200" :value="$values['street'] ?? null" />
            <x-vdbs.forms.form-grid :columns="2">
                <x-vdbs.forms.input name="postal_code" label="Postleitzahl" :optional="true" maxlength="10" width="10" :value="$values['postal_code'] ?? null" />
                <x-vdbs.forms.input name="city" label="Ort" :optional="true" maxlength="100" :value="$values['city'] ?? null" />
            </x-vdbs.forms.form-grid>
        </x-vdbs.forms.form-section>

        <x-vdbs.forms.form-section title="Kontakt">
            <x-vdbs.forms.form-grid :columns="2">
                <x-vdbs.forms.input name="contact_name" label="Ansprechperson" :optional="true" maxlength="150" :value="$values['contact_name'] ?? null" />
                <x-vdbs.forms.input name="contact_phone" label="Telefon" type="tel" :optional="true" maxlength="60" :value="$values['contact_phone'] ?? null" />
            </x-vdbs.forms.form-grid>
            <x-vdbs.forms.form-grid :columns="2">
                <x-vdbs.forms.input name="contact_email" label="E-Mail" type="email" :optional="true" maxlength="190" :value="$values['contact_email'] ?? null" />
                <x-vdbs.forms.input name="website" label="Webseite" type="url" :optional="true" maxlength="255" :value="$values['website'] ?? null" hint="z. B. www.aula-sued.de" />
            </x-vdbs.forms.form-grid>
        </x-vdbs.forms.form-section>

        <x-vdbs.forms.form-section title="Beschreibung und Ausstattung">
            <x-vdbs.forms.textarea name="description" label="Beschreibung" :optional="true" :rows="4" maxlength="2000" :counter="true" :value="$values['description'] ?? null" hint="Was ist das für ein Ort und wofür eignet er sich?" />
            <x-vdbs.forms.textarea name="features" label="Eigenschaften" :optional="true" :rows="3" maxlength="1000" :rich="false" :value="$values['features'] ?? null" hint="Eine Angabe pro Zeile, z. B. barrierefrei, Tageslicht, Parkplätze" />
            <x-vdbs.forms.textarea name="equipment" label="Ausstattung" :optional="true" :rows="3" maxlength="1000" :rich="false" :value="$values['equipment'] ?? null" hint="Eine Angabe pro Zeile, z. B. Beamer, Flipchart, WLAN, Küche" />
            <x-vdbs.forms.form-grid :columns="2">
                <x-vdbs.forms.input name="capacity" label="Plätze" type="number" min="1" max="2000" :optional="true" :value="$values['capacity'] ?? null" />
                @if ($editing)
                    <x-vdbs.forms.checkbox name="active" label="Aktiv (bei neuen Terminen wählbar)" :checked="(bool) ($values['active'] ?? true)" />
                @endif
            </x-vdbs.forms.form-grid>
        </x-vdbs.forms.form-section>

        <x-slot:actions>
            <x-vdbs.actions.button type="submit" icon="save">{{ $editing ? 'Speichern' : 'Raum anlegen' }}</x-vdbs.actions.button>
            <x-vdbs.actions.button variant="text" :href="route('seminar-rooms.index')">Abbrechen</x-vdbs.actions.button>
        </x-slot:actions>
    </x-vdbs.forms.form>
</x-layouts.app>
