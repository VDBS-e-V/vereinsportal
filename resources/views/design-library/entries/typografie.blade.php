<p>Hausschrift Lato (selbst gehostet): 400 Fließtext, 700 Betonung, 900 nur Überschriften. Für
Hero-/Kampagnentitel (<code>--font-size-display</code>) zusätzlich NeulandFont über
<code>--font-family-display</code> - bewusst nicht auf normale Überschriften (h1-h4) angewendet.</p>
@foreach (['display' => 'Display', 'h1' => 'Überschrift 1', 'h2' => 'Überschrift 2', 'h3' => 'Überschrift 3', 'h4' => 'Überschrift 4', 'h5' => 'Überschrift 5 (Kopfzeilen-Navigation)', 'body-lg' => 'Lesetext groß', 'body' => 'Fließtext', 'button' => 'Button-Beschriftung', 'small' => 'Meta und Labels', 'caption' => 'Caption'] as $size => $label)
    @php $font = $size === 'display' ? 'var(--font-family-display)' : 'var(--font-family-base)'; @endphp
    <p style="font-size:var(--font-size-{{ $size }});font-family:{{ $font }};max-width:none;margin-bottom:var(--space-2)"><strong>{{ $label }}</strong> <code>--font-size-{{ $size }}</code>{{ $size === 'display' ? ' · --font-family-display' : '' }}</p>
@endforeach
