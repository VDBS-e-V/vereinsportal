@php($crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Koordination'], ['label' => 'Feedbackformulare', 'href' => route('feedback-forms.index')], ['label' => 'Importieren']])
<x-layouts.app title="Variante importieren" width="medium">
    <x-vdbs.layout.page-header title="Variante importieren" lead="Eine Fragebogen-Datei aus dem Portal (JSON) wird als neue Variante der Gruppe angelegt, die in der Datei steht. Die Fragen werden genauso geprüft wie beim Bearbeiten." :breadcrumb="$crumbs" />

    <x-vdbs.forms.form :action="route('feedback-forms.import.store')" :files="true" :summary="false">
        <x-vdbs.forms.form-section title="Datei">
            <x-vdbs.forms.select name="audience" label="Gruppe" :optional="true" placeholder="Wie in der Datei" :options="$audiences" hint="Leer lassen, dann gilt die Gruppe aus der Datei. Eine Datei ohne Gruppe braucht hier eine Auswahl." />
            <x-vdbs.forms.file name="file" label="Fragebogen-Datei (.json)" :required="true" accept=".json,application/json" hint="Bis 512 KB. Exportieren Sie zuerst eine Variante, dann haben Sie das richtige Format." />
        </x-vdbs.forms.form-section>

        <x-vdbs.forms.form-section title="So funktioniert der Import">
            <ul style="margin:0;padding-left:var(--space-5)">
                <li>Eine Variante legt eine neue Variante an. Ein Gruppenpaket legt alle Varianten der Gruppe auf einmal an. Vorhandene Formulare bleiben unverändert.</li>
                <li>Die Gruppe (SuS, LuL oder Teamende) steht in der Datei. Sie lässt sich nach dem Import nicht mehr ändern.</li>
                <li>Ist eine Frage ungültig, wird nichts importiert, und die Meldung nennt die Frage.</li>
            </ul>
        </x-vdbs.forms.form-section>

        <x-vdbs.forms.form-section title="Beispieldateien">
            <p style="margin:0 0 var(--space-3)">Zum Ausprobieren und als Vorlage. Beide Dateien lassen sich ohne Änderung importieren.</p>
            <ul style="margin:0;padding-left:var(--space-5);display:grid;gap:var(--space-2)">
                <li><a href="{{ route('feedback-forms.example', 'variante') }}">Beispiel: eine Variante (JSON)</a> · fünf Fragen mit Skala, Emoji, Mehrfach- und Einfachauswahl</li>
                <li><a href="{{ route('feedback-forms.example', 'gruppenpaket') }}">Beispiel: Gruppenpaket (JSON)</a> · zwei Varianten für Lehrkräfte</li>
            </ul>
        </x-vdbs.forms.form-section>

        <x-vdbs.forms.form-section title="Aufbau der Datei">
            <p style="margin:0 0 var(--space-3)">Die Datei entsteht beim Export. Wer sie von Hand schreibt, hält sich an diese Felder:</p>
            <div style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse;font-size:var(--font-size-small)">
                    <thead><tr><th style="text-align:left;padding:var(--space-2);border-bottom:2px solid var(--border-default)">Feld</th><th style="text-align:left;padding:var(--space-2);border-bottom:2px solid var(--border-default)">Bedeutung</th></tr></thead>
                    <tbody>
                        <tr><td style="padding:var(--space-2)"><code>format</code></td><td style="padding:var(--space-2)">Immer <code>vdbs-feedback-form</code></td></tr>
                        <tr><td style="padding:var(--space-2)"><code>audience</code></td><td style="padding:var(--space-2)"><code>students</code> (SuS), <code>teachers</code> (LuL) oder <code>team</code> (Teamende)</td></tr>
                        <tr><td style="padding:var(--space-2)"><code>title</code>, <code>intro</code></td><td style="padding:var(--space-2)">Titel (Pflicht) und Einleitung</td></tr>
                        <tr><td style="padding:var(--space-2)"><code>questions</code></td><td style="padding:var(--space-2)">Liste der Fragen, höchstens 40. Jede Frage hat <code>id</code>, <code>type</code>, <code>text</code> und je nach Typ <code>options</code>, <code>steps</code>, <code>labels</code>, <code>display</code>, <code>preselect</code>, <code>group</code>, <code>required</code>, <code>hint</code></td></tr>
                    </tbody>
                </table>
            </div>
        </x-vdbs.forms.form-section>

        <x-slot:actions>
            <x-vdbs.actions.button type="submit" icon="upload">Importieren</x-vdbs.actions.button>
            <x-vdbs.actions.button variant="text" :href="route('feedback-forms.index')">Abbrechen</x-vdbs.actions.button>
        </x-slot:actions>
    </x-vdbs.forms.form>
</x-layouts.app>
