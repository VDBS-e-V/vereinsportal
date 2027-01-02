{{-- Felder „Details und Honorar“, genutzt beim Anlegen (Schritt 2) und bei der Bearbeitung. Erwartet $values und $honorarium / $leaderRate (Formwerte). --}}
<x-vdbs.forms.form-section title="Details">
    <x-vdbs.forms.form-grid :columns="2">
        <x-vdbs.forms.input name="grade_level" label="Klassenstufe" :optional="true" :value="$values['grade_level'] ?? null" hint="z. B. Klasse 7 bis 10" maxlength="100" />
        <x-vdbs.forms.input name="expected_participants" label="Erwartete Teilnehmende" type="number" min="1" max="2000" :optional="true" :value="$values['expected_participants'] ?? null" />
    </x-vdbs.forms.form-grid>
    <x-vdbs.forms.input name="location_notes" label="Hinweise zum Ort" :optional="true" maxlength="500" :value="$values['location_notes'] ?? null" hint="Anreise, Ansprechperson vor Ort. Die Räume trag bei den Terminen ein." />
</x-vdbs.forms.form-section>
<x-vdbs.forms.form-section title="Honorar">
    <x-vdbs.forms.form-grid :columns="2">
        <x-vdbs.forms.input name="honorarium" label="Honorar je Teamende (Euro)" :optional="true" maxlength="12" :value="$values['honorarium'] ?? null" hint="Je Person und Seminar, z. B. 150,00. Leer, wenn es noch nicht feststeht." />
        <x-vdbs.forms.input name="leader_rate" label="Zuschlag Seminarleitung (Euro)" :optional="true" maxlength="12" :value="$values['leader_rate'] ?? null" hint="Zusätzlich je Person, die die Seminarleitung übernimmt." />
    </x-vdbs.forms.form-grid>
</x-vdbs.forms.form-section>
