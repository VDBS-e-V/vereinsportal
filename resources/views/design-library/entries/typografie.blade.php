<p>Hausschrift <strong>Lato</strong> (selbst gehostet, kein Google-Fonts-CDN): 400 Fließtext, 700 Betonung,
900 nur Überschriften. <strong>NeulandFont</strong> (Corporate Design 2026) nur für
<code>--font-size-display</code> (Hero-/Kampagnentitel und das Ribbon-Markenelement) - alle anderen
Überschriften bleiben bewusst Lato, da der Marker-Font bei kleineren Größen schwerer lesbar ist.</p>

<div class="vdbs-library-demo">
    <p style="font-size:var(--font-size-display);font-family:var(--font-family-display);max-width:none;margin-bottom:var(--space-2)"><strong>Display</strong> <code>--font-size-display</code> · <code>--font-family-display</code> (NeulandFont)</p>
    @foreach (['h1' => 'Überschrift 1', 'h2' => 'Überschrift 2', 'h3' => 'Überschrift 3', 'h4' => 'Überschrift 4', 'h5' => 'Überschrift 5 (z. B. Bereichstitel im Header)', 'body-lg' => 'Lesetext groß', 'body' => 'Fließtext', 'small' => 'Meta und Labels', 'caption' => 'Caption'] as $size => $label)
        <p style="font-size:var(--font-size-{{ $size }});max-width:none;margin-bottom:var(--space-2)"><strong>{{ $label }}</strong> <code>--font-size-{{ $size }}</code></p>
    @endforeach
</div>

<p>Display und Überschriften 1–4 sind <strong>fluid</strong> (<code>clamp()</code>): sie wachsen zwischen
Mobil- und Desktop-Breite stufenlos mit, statt bei einer festen Größe zu bleiben. Fließtext, Meta und
Caption bleiben bewusst fest.</p>
