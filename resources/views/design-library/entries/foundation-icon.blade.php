@php
    $names = fn (string $dir) => collect(glob(resource_path("icons/{$dir}/*.svg")) ?: [])
        ->map(fn (string $path) => pathinfo($path, PATHINFO_FILENAME))
        ->sort()
        ->values();

    $lucide = $names('lucide');
    $brand = $names('brand');
@endphp

<p>Paket <strong>Foundation</strong> · <code>&lt;x-vdbs.icon&gt;</code></p>

<p>Inline-SVGs im Lucide-Stil (gleiche viewBox-/Stroke-Konventionen), über <code>name</code> eingebunden.
Ohne <code>label</code> sind Icons dekorativ (<code>aria-hidden</code>); mit <code>label</code> werden sie
zu einem beschrifteten Bild (<code>role="img"</code>) - das ist bei alleinstehenden Icon-Buttons nötig.</p>

<h2>Lucide-Icons ({{ $lucide->count() }})</h2>
<div class="vdbs-library-demo" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(7rem,1fr));gap:var(--space-4)">
    @foreach ($lucide as $name)
        <div style="display:flex;flex-direction:column;align-items:center;gap:var(--space-2);text-align:center">
            <x-vdbs.icon :name="$name" :size="24" />
            <code style="font-size:var(--font-size-caption);overflow-wrap:anywhere">{{ $name }}</code>
        </div>
    @endforeach
</div>

<h2>Marken-Icons ({{ $brand->count() }})</h2>
<p>Für soziale Medien im Footer, nicht Teil des Lucide-Satzes.</p>
<div class="vdbs-library-demo" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(7rem,1fr));gap:var(--space-4)">
    @foreach ($brand as $name)
        <div style="display:flex;flex-direction:column;align-items:center;gap:var(--space-2);text-align:center">
            <x-vdbs.icon :name="$name" :size="24" />
            <code style="font-size:var(--font-size-caption);overflow-wrap:anywhere">{{ $name }}</code>
        </div>
    @endforeach
</div>
