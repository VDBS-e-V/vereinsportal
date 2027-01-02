{{-- Felder „Schule und Leistung“, genutzt beim Anlegen (Schritt 1) und bei der Bearbeitung. Erwartet $values, $typeOptions, $schoolOptions, $coordinationOptions; $seminar nur beim Bearbeiten. --}}
<x-vdbs.forms.form-section title="Schule und Leistung">
    <x-vdbs.forms.input name="title" label="Titel" :required="true" :value="$values['title'] ?? null" hint="z. B. SV-Tage Herbst 2026" maxlength="200" />
    <x-vdbs.forms.form-grid :columns="2">
        <x-vdbs.forms.select name="type" label="Leistung" :required="true" :options="$typeOptions" :value="$values['type'] ?? null" />
        <x-vdbs.forms.select name="partner_id" label="Schule" placeholder="Bitte wählen" :optional="true" :options="$schoolOptions" :value="$values['partner_id'] ?? null" hint="Nur Partnerschulen. Pflicht, außer bei einer Großveranstaltung." />
    </x-vdbs.forms.form-grid>
    <x-vdbs.forms.checkbox name="large_event" label="Großveranstaltung (keine einzelne Schule; wird später gesondert geplant)" :checked="(bool) ($values['large_event'] ?? false)" />
    <x-vdbs.forms.select name="coordination_id" label="Zuständige Koordination" placeholder="Bitte wählen" :optional="true" :options="$coordinationOptions" :value="$values['coordination_id'] ?? null" hint="Nur bei einer Großveranstaltung. Bei einer Schule übernehmen wir deren Koordination." />
    @isset($seminar)
        <x-vdbs.forms.input name="number_display" label="Seminarnummer" :value="$seminar->number" :readonly="true" hint="Wird beim Anlegen vergeben und lässt sich nicht ändern." />
    @endisset
</x-vdbs.forms.form-section>
