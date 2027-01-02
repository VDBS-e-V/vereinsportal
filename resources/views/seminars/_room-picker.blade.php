@props(['selectedId' => null, 'selectedLabel' => null, 'name' => 'room_id'])

{{--
    Raumauswahl mit Suche (Räumlichkeiten-Datenbank). Ohne JavaScript bleibt das Feld leer: dann wird der Termin ohne Raum eingetragen,
    und die freie Ortsangabe kann genutzt werden. Mit JavaScript sucht das Feld ab zwei Zeichen (resources/js/seminar-rooms.js).
--}}

<div class="vdbs-room-picker" data-room-picker data-room-url="{{ route('seminar-rooms.search') }}">
    <x-vdbs.forms.input name="room_query" label="Raum suchen" :optional="true" type="search" autocomplete="off" hint="Name, Ort oder Schule eingeben, dann einen Treffer wählen" data-room-search />
    <input type="hidden" name="{{ $name }}" value="{{ $selectedId }}" data-room-id>
    <p data-room-selected aria-live="polite">
        @if ($selectedLabel) Gewählt: {{ $selectedLabel }} @else Kein Raum gewählt. @endif
    </p>
    <ul data-room-results hidden aria-label="Treffer der Raumsuche"></ul>
</div>
