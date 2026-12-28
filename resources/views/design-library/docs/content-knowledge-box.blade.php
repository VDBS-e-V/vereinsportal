<p>Paket <strong>Inhalte</strong> · <code>&lt;x-vdbs.content.knowledge-box&gt;</code> ·
<a href="{{ route('design-library.show', 'content-knowledge-box') }}">Zur Beispielseite</a></p>

<h2>Wofür</h2>
<p>Pastellmint-Fläche (Corporate Design 2026) für Hintergrundwissen und Fakten innerhalb eines längeren
Textes.</p>

<h2>Wann verwenden</h2>
<ul>
    <li>Für einen abgegrenzten Fakten-/Wissensblock in redaktionellen Inhalten (z. B. Methodenbeschreibungen).</li>
</ul>

<h2>Wann nicht verwenden</h2>
<ul>
    <li>Für Reflexions-/Diskussionsfragen - dafür <code>&lt;x-vdbs.content.reflection-box&gt;</code> (Lila
        statt Mint).</li>
    <li>Für Statusmeldungen (Erfolg, Warnung, Fehler) - dafür <code>&lt;x-vdbs.feedback.alert&gt;</code>.</li>
</ul>

<h2>Eigenschaften</h2>
<x-vdbs.data.table caption="Eigenschaften von knowledge-box" :columns="[
    ['key' => 'p', 'label' => 'Eigenschaft'],
    ['key' => 'v', 'label' => 'Werte'],
    ['key' => 'd', 'label' => 'Bedeutung'],
]">
    <tr><th scope="row"><code>heading</code></th><td>Text (optional)</td><td>Überschrift; ohne Angabe nur Fließtext im Slot</td></tr>
</x-vdbs.data.table>

<h2>Barrierefreiheit</h2>
<p>Die Mint-Fläche hat ausreichend Kontrast zu Ink-Text (WCAG AA). Die Abgrenzung vom übrigen Text erfolgt
über Fläche und Abstand, nicht allein über Farbe.</p>
