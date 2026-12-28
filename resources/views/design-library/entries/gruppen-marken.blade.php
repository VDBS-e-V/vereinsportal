<p>Paket <strong>Daten</strong> · <code>&lt;x-vdbs.data.group-mark&gt;</code></p>
<p>Form, Farbe und Zahl 1–6; Zuordnung der Portal-Bereiche (siehe <a href="{{ route('design-library.show', 'portal-bereiche') }}">Portal-Bereiche</a>).</p>

<div class="vdbs-library-demo" style="display:flex;flex-wrap:wrap;gap:var(--space-4)">
    @foreach (range(1, 6) as $n)
        <x-vdbs.data.group-mark :number="$n" />
    @endforeach
</div>
<p>Marken bestehen immer aus Form, Farbe und Zahl; die Bedeutung hängt nie an der Farbe allein.</p>
