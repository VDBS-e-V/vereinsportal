@props(['title', 'href', 'description' => null, 'meta' => [], 'variant' => 'default'])

{{--
    Record Item (Paket "Daten"): Zeile einer klickbaren Liste - Titel (Link), optionale Beschreibung,
    Meta-Angaben und rechtsbündige Aktionen. Gehört in eine Liste, z. B. <x-vdbs.data.record-list>.
    title        Linktext
    href         Ziel des Titel-Links
    description  optionaler Fließtext darunter
    meta         Liste von Texten, z. B. ['Erstellt am 1.1.2026', 'Von Erika Musterfrau']
    Slot: Aktionen (Buttons), rechtsbündig neben dem Inhalt
--}}

@php
    $variants = ['default'];
    $variant = in_array($variant, $variants, true) ? $variant : 'default';
@endphp

<li {{ $attributes->class(['vdbs-record-item', "vdbs-record-item--{$variant}"]) }}>
    <div class="vdbs-record-item__main">
        <p class="vdbs-record-item__title"><a href="{{ $href }}">{{ $title }}</a></p>

        @if ($description)
            <p class="vdbs-record-item__description">{{ $description }}</p>
        @endif

        @if ($meta !== [])
            <p class="vdbs-record-item__meta">
                @foreach ($meta as $item)
                    <span>{{ $item }}</span>
                @endforeach
            </p>
        @endif
    </div>

    @unless ($slot->isEmpty())
        <div class="vdbs-record-item__actions">
            {{ $slot }}
        </div>
    @endunless
</li>
