@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Teamende'], ['label' => 'Seminare', 'href' => route('seminar-applications.index')], ['label' => $seminar->title]];
    $submitted = $report?->submitted_at;
@endphp

<x-layouts.app title="Seminarbericht" width="medium">
    <x-vdbs.layout.page-header title="Seminarbericht" :lead="'Seminar „'.$seminar->title.'“. Bitte nach dem letzten Termin ausfüllen.'" :breadcrumb="$crumbs" />

    @if ($submitted)
        <x-vdbs.feedback.alert variant="success">Eingereicht am {{ $submitted->format('d.m.Y') }}. Sie können den Bericht bei Bedarf noch ändern.</x-vdbs.feedback.alert>
    @endif

    <x-vdbs.forms.form :action="route('seminar-applications.report.save', $seminar)" method="put" :summary="false" style="margin-top:var(--space-5)">
        <x-vdbs.forms.form-section title="Verlauf">
            <x-vdbs.forms.textarea name="course" label="Wie verlief das Seminar?" :optional="true" :rows="6" :value="$report?->course" />
            <x-vdbs.forms.input name="participants_actual" type="number" min="0" label="Tatsächliche Teilnehmende" :optional="true" :value="$report?->participants_actual" />
        </x-vdbs.forms.form-section>
        <x-vdbs.forms.form-section title="Auffälligkeiten und Empfehlungen">
            <x-vdbs.forms.textarea name="incidents" label="Besonderheiten oder Auffälligkeiten" :optional="true" :rows="4" :value="$report?->incidents" />
            <x-vdbs.forms.textarea name="recommendations" label="Empfehlungen für die nächste Durchführung" :optional="true" :rows="4" :value="$report?->recommendations" />
        </x-vdbs.forms.form-section>
        <x-vdbs.forms.checkbox name="submit" value="1" label="Bericht jetzt einreichen (ist dann für die Koordination abgeschlossen)" />
        <x-slot:actions><x-vdbs.actions.button type="submit" icon="save">Speichern</x-vdbs.actions.button></x-slot:actions>
    </x-vdbs.forms.form>
</x-layouts.app>
