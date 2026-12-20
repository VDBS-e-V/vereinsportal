<p>Drei neue Bausteine aus der Corporate-Design-Vorgabe (2026-12-20): Wissensbox, Reflexionsbox und die Markierungsfläche.</p>

<h2>Wissensbox</h2>
<p>Pastellmint-Fläche, Überschrift Dunkelmint, Fließtext Anthrazit. Für Hintergrundwissen und Fakten.</p>
<x-vdbs.content.knowledge-box heading="Wussten Sie schon?">
    <p>Demokratiebildung beginnt lange vor der ersten Wahl – in jeder Klasse, in der Kinder mitbestimmen dürfen.</p>
</x-vdbs.content.knowledge-box>

<h2>Reflexionsbox</h2>
<p>Pastelllila-Fläche, Überschrift Markenlila, Fließtext Anthrazit. Für Reflexions- und Diskussionsfragen.</p>
<x-vdbs.content.reflection-box heading="Was bedeutet Beteiligung für dich?">
    <p>Nehmt euch fünf Minuten Zeit und sammelt in der Gruppe erste Gedanken dazu.</p>
</x-vdbs.content.reflection-box>

<p>Mit <code>prompt</code> für kurze, plakative Impulsfragen (NeulandFont statt Lato - nicht für Fließtext):</p>
<x-vdbs.content.reflection-box heading="Wer entscheidet eigentlich?" :prompt="true" />

<h2>Markierungsfläche</h2>
<p>Leicht geneigtes (ca. 2°) grafisches Markenelement für kurze, wichtige Botschaften - nicht für allgemeine Überschriften.</p>
<p>
    <x-vdbs.content.highlight>Mitmachen lohnt sich!</x-vdbs.content.highlight>
    &nbsp;
    <x-vdbs.content.highlight tone="lila">Jetzt mitbestimmen.</x-vdbs.content.highlight>
</p>
