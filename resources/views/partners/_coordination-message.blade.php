{{-- Nachrichtenfenster an die Koordination einer aktiven Schule (Liste und Schulseite). $partner, $id --}}
<x-vdbs.overlays.confirm-dialog :id="$id" title="Der Koordination schreiben" :action="route('partners.coordination.message', $partner)" confirm-label="Nachricht senden">
    <p style="margin:0 0 var(--space-4);">An <strong>{{ $partner->coordination->name }}</strong> ({{ $partner->coordination->email }}). Der Betreff beginnt mit „Schule {{ $partner->name }} · “. Antworten gehen an dich.</p>
    <x-slot:fields>
        <x-vdbs.forms.input name="topic" label="Betreff" :required="true" maxlength="200" hint="z. B. Terminwunsch für den Herbst" />
        <x-vdbs.forms.textarea name="body" label="Nachricht" :required="true" maxlength="5000" :rows="6" />
    </x-slot:fields>
</x-vdbs.overlays.confirm-dialog>
