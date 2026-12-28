<p>Paket <strong>Inhalte</strong> · <code>&lt;x-vdbs.content.reflection-box&gt;</code> ·
<a href="{{ route('design-library.show', 'content-reflection-box') }}">Zur Beispielseite</a></p>

<h2>Wofür</h2>
<p>Pastelllila-Fläche (Corporate Design 2026) für Reflexions- und Diskussionsfragen innerhalb eines
längeren Textes.</p>

<h2>Wann verwenden</h2>
<ul>
    <li>Für Reflexions-/Diskussionsfragen in redaktionellen Inhalten.</li>
    <li><code>prompt="true"</code> für kurze, plakative Impulsfragen (NeulandFont) - nicht für Fließtext
        oder lange Fragen.</li>
</ul>

<h2>Wann nicht verwenden</h2>
<ul>
    <li>Für reines Hintergrundwissen - dafür <code>&lt;x-vdbs.content.knowledge-box&gt;</code> (Mint statt Lila).</li>
</ul>

<h2>Eigenschaften</h2>
<x-vdbs.data.table caption="Eigenschaften von reflection-box" :columns="[
    ['key' => 'p', 'label' => 'Eigenschaft'],
    ['key' => 'v', 'label' => 'Werte'],
    ['key' => 'd', 'label' => 'Bedeutung'],
]">
    <tr><th scope="row"><code>heading</code></th><td>Text (optional)</td><td>Überschrift</td></tr>
    <tr><th scope="row"><code>prompt</code></th><td>true / false</td><td>kurze, plakative Impulsfrage in NeulandFont statt normaler Überschrift</td></tr>
</x-vdbs.data.table>

<h2>Barrierefreiheit</h2>
<p>Die Lila-Fläche hat ausreichend Kontrast zu Ink-Text (WCAG AA). Die Abgrenzung vom übrigen Text erfolgt
über Fläche und Abstand, nicht allein über Farbe.</p>
