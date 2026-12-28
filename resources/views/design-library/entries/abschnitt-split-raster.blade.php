<p>Paket <strong>Layout</strong> · <code>&lt;x-vdbs.layout.section&gt;</code>, <code>&lt;x-vdbs.layout.split&gt;</code>, <code>&lt;x-vdbs.layout.grid&gt;</code></p>

<h2>Abschnitt</h2>
<div class="vdbs-library-demo">
    <x-vdbs.layout.section title="Das VDBS Serviceportal" lead="Die zentrale Anlaufstelle für alle Informationen." align="center">
        <p>Inhalt des Abschnitts.</p>
        <x-slot:actions><x-vdbs.actions.button href="#" variant="primary" icon="arrow-right" icon-position="end">Mehr erfahren</x-vdbs.actions.button></x-slot:actions>
    </x-vdbs.layout.section>
</div>

<h2>Abschnitt als Band</h2>
<div class="vdbs-library-demo">
    <x-vdbs.layout.section title="Haltung und Verantwortung" variant="band">
        <p>Text auf grauer Fläche.</p>
    </x-vdbs.layout.section>
</div>

<h2>Split</h2>
<div class="vdbs-library-demo">
    <x-vdbs.layout.split title="Zugang zum Portal">
        <p>Text neben dem Bild.</p>
        <x-slot:actions><x-vdbs.actions.button>Zum Portal</x-vdbs.actions.button></x-slot:actions>
        <x-slot:media><x-vdbs.media.figure :src="placeholder('split')" alt="" /></x-slot:media>
    </x-vdbs.layout.split>
</div>

<h2>Split umgekehrt</h2>
<div class="vdbs-library-demo">
    <x-vdbs.layout.split title="Forschung" :reverse="true">
        <p>Bild links, Text rechts.</p>
        <x-slot:media><x-vdbs.media.figure :src="placeholder('split', 2)" alt="" /></x-slot:media>
    </x-vdbs.layout.split>
</div>

<h2>Raster</h2>
<div class="vdbs-library-demo">
    <x-vdbs.layout.grid :columns="3">
        <x-vdbs.cards.card title="Eins">Inhalt</x-vdbs.cards.card>
        <x-vdbs.cards.card title="Zwei">Inhalt</x-vdbs.cards.card>
        <x-vdbs.cards.card title="Drei">Inhalt</x-vdbs.cards.card>
    </x-vdbs.layout.grid>
</div>
