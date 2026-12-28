@props(['text', 'copy' => null])

{{--
    Text, der beim Anklicken in die Zwischenablage kopiert wird (Paket "data"), z. B. eine Anschrift.
    copy: abweichender Text für die Zwischenablage (z. B. die ganze Anschrift, wenn nur der Ort angezeigt wird).
    Ohne JavaScript steht der Text normal da; mit JavaScript wird er zum Knopf und meldet „Kopiert“.
--}}

<span class="vdbs-no-js">{{ $text }}</span>
<button type="button" class="vdbs-copy vdbs-js-only" data-vdbs-copy="{{ $copy ?? $text }}" title="Zum Kopieren anklicken">{{ $text }}<x-vdbs.icon name="copy" :size="16" /></button>
