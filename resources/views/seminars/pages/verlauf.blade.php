{{-- Unterseite „Verlauf“: alle Änderungen am Seminar und Notizen. $eventText kommt aus show.blade.php. --}}
<section aria-labelledby="history-heading">
    <h2 id="history-heading" style="font-size:var(--font-size-h3)">Verlauf</h2>

    <x-vdbs.data.timeline label="Verlauf des Seminars">
        @foreach ($seminar->events as $event)
            <x-vdbs.data.timeline-item :title="$event->type->label()" :time="$event->occurred_at->format('d.m.Y, H:i')" :datetime="$event->occurred_at->toIso8601String()" :actor="$event->actor_label ?? 'automatisch'" :tone="$event->type->tone()" icon="clock">{{ $eventText($event) }}</x-vdbs.data.timeline-item>
        @endforeach
    </x-vdbs.data.timeline>

    @if ($canManage)
        <x-vdbs.forms.form :action="route('seminars.note', $seminar)" :summary="false" style="margin-top:var(--space-6)">
            <x-vdbs.forms.textarea name="note" label="Notiz hinzufügen" maxlength="500" :counter="true" :rows="2" :required="true" />
            <x-slot:actions><x-vdbs.actions.button type="submit" variant="secondary" icon="plus">Notiz speichern</x-vdbs.actions.button></x-slot:actions>
        </x-vdbs.forms.form>
    @endif
</section>
