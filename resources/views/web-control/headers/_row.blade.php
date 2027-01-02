{{-- Eine Zeile des Menü-Editors. $row: id, depth (0 oberste Ebene, 1 Untereintrag), label, target, url, group, active. Ziele: siehe App\Modules\WebControl\Services\WebMenu. --}}
@php
    $knownTarget = in_array($row['target'], ['', 'group', 'external'], true) || array_key_exists($row['target'], $targets);
@endphp
<li class="vdbs-menu-editor__row" data-menu-row data-depth="{{ $row['depth'] }}" data-id="{{ $row['id'] ?? '' }}">
    <div class="vdbs-menu-editor__head">
        {{-- Griff zum Ziehen. Tastatur: die Schaltflächen unter dem Eintrag verschieben ihn ebenso. --}}
        <span class="vdbs-menu-editor__handle" draggable="true" data-menu-handle title="Ziehen, um die Reihenfolge zu ändern" aria-hidden="true">⋮⋮</span>

        <div class="vdbs-menu-editor__fields">
            <label class="vdbs-menu-editor__field">
                <span>Bezeichnung (Anzeigename)</span>
                <input type="text" maxlength="120" value="{{ $row['label'] }}" data-menu-label>
            </label>

            <label class="vdbs-menu-editor__field">
                <span>Ziel</span>
                <select data-menu-target>
                    <option value="" @selected($row['target'] === '')>Bitte wählen</option>
                    <option value="group" @selected($row['target'] === 'group')>Sammelpunkt (ohne eigenes Ziel)</option>
                    <option value="external" @selected($row['target'] === 'external')>Externe Adresse</option>
                    @foreach (collect($targets)->groupBy('area', true) as $areaLabel => $options)
                        <optgroup label="{{ $areaLabel }}">
                            @foreach ($options as $value => $option)
                                <option value="{{ $value }}" @selected($row['target'] === $value)>{{ $option['label'] }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                    @unless ($knownTarget)
                        <option value="{{ $row['target'] }}" selected>Seite nicht mehr im Katalog – bitte neu wählen</option>
                    @endunless
                </select>
            </label>

            <label class="vdbs-menu-editor__field" data-menu-url-field @if ($row['target'] !== 'external') hidden @endif>
                <span>Adresse</span>
                <input type="text" maxlength="500" value="{{ $row['url'] }}" placeholder="https://… oder /kontakt" data-menu-url>
            </label>

            <label class="vdbs-menu-editor__check">
                <input type="checkbox" data-menu-active @checked($row['active'])>
                <span>Im Menü anzeigen</span>
            </label>
        </div>
    </div>

    <div class="vdbs-menu-editor__actions" role="group" aria-label="Eintrag verschieben und bearbeiten">
        <button type="button" class="vdbs-menu-editor__btn" data-menu-action="up">Nach oben</button>
        <button type="button" class="vdbs-menu-editor__btn" data-menu-action="down">Nach unten</button>
        <button type="button" class="vdbs-menu-editor__btn" data-menu-action="indent" title="Wird Untereintrag des Eintrags darüber">Eine Ebene tiefer</button>
        <button type="button" class="vdbs-menu-editor__btn" data-menu-action="outdent" title="Wird oberste Ebene">Eine Ebene höher</button>
        <button type="button" class="vdbs-menu-editor__btn vdbs-menu-editor__btn--danger" data-menu-action="remove">Entfernen</button>
    </div>
</li>
