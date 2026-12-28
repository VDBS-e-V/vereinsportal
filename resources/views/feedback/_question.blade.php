@php
    $id = $question['id'];
    $name = 'a_'.$id;
    $type = $question['type'];
    $required = ! empty($question['required']);
    $optional = ! $required;
    $hint = ($question['hint'] ?? '') !== '' ? $question['hint'] : null;
    $text = $question['text'];
    $display = $question['display'] ?? 'list';
    $options = isset($question['options']) ? array_combine($question['options'], $question['options']) : [];
    $sid = 'fb-'.$id;
@endphp

<div style="margin-bottom:var(--space-10)">
    @if (in_array($type, ['short', 'name'], true))
        <x-vdbs.forms.input :name="$name" :label="$text" maxlength="150" :hint="$hint" :required="$required" :optional="$optional" autocomplete="off" />
    @elseif (in_array($type, ['long', 'text'], true))
        <x-vdbs.forms.textarea :name="$name" :label="$text" :rich="false" :rows="4" maxlength="2000" :counter="true" :hint="$hint" :required="$required" :optional="$optional" />
    @elseif ($type === 'number')
        <x-vdbs.forms.input :name="$name" :label="$text" type="number" step="1" :hint="$hint" :required="$required" :optional="$optional" />
    @elseif ($type === 'scale')
        @php
            $steps = (int) ($question['steps'] ?? 5);
            $labels = $question['labels'] ?? [];
        @endphp
        <x-vdbs.forms.fieldset :legend="$text" :name="$name" :hint="$hint" :required="$required" :optional="$optional">
            {{-- Der Schieberegler selbst hat keinen Namen: Erst eine Bewegung schreibt den Wert ins versteckte Feld. Ohne Angabe bleibt die Frage leer. --}}
            <input type="hidden" name="{{ $name }}" id="{{ $sid }}" value="">
            <input type="range" class="vdbs-slider" min="1" max="{{ $steps }}" step="1" value="{{ intdiv($steps + 1, 2) }}" data-vdbs-slider="{{ $sid }}" aria-label="{{ $text }}">
            <p data-vdbs-slider-output="{{ $sid }}" style="margin:var(--space-2) 0 0;font-size:var(--font-size-small);color:var(--text-muted)">Zum Antworten den Regler bewegen. Ohne Bewegung bleibt die Frage offen.</p>
            <div style="display:flex;justify-content:space-between;gap:var(--space-1);font-size:var(--font-size-small);line-height:1.25;margin-top:var(--space-1)">
                @foreach (range(1, $steps) as $step)
                    <span style="text-align:center;flex:1">{{ $step }}@if (isset($labels[$step - 1]))<br><span style="color:var(--text-muted)">{{ $labels[$step - 1] }}</span>@endif</span>
                @endforeach
            </div>
        </x-vdbs.forms.fieldset>
    @elseif ($type === 'emoji')
        @php
            $emojiOptions = [];
            foreach (\App\Modules\Feedback\Support\FeedbackDefaults::EMOJIS as $index => $emoji) {
                $emojiOptions[$index + 1] = $emoji;
            }
        @endphp
        <x-vdbs.forms.radio-group :name="$name" :legend="$text" :options="$emojiOptions" layout="inline" :value="! empty($question['preselect']) ? 3 : null" :hint="$hint" :required="$required" :optional="$optional" />
    @elseif ($type === 'yesno')
        <x-vdbs.forms.radio-group :name="$name" :legend="$text" :options="['yes' => 'Ja', 'no' => 'Nein']" layout="inline" :hint="$hint" :required="$required" :optional="$optional" />
    @elseif (in_array($type, ['single', 'choice'], true) && $display === 'dropdown')
        <div>
            <label for="{{ $sid }}-filter" style="display:block;font-weight:var(--font-weight-medium);margin-bottom:var(--space-1)">{{ $text }}</label>
            <input type="search" id="{{ $sid }}-filter" class="vdbs-control vdbs-control--size-m" placeholder="Antworten durchsuchen" data-vdbs-option-filter="{{ $sid }}" style="margin-bottom:var(--space-2)" aria-label="Antworten durchsuchen">
            <x-vdbs.forms.select :name="$name" :id="$sid" :label="$text" :labelHidden="true" placeholder="Bitte wählen" :options="$options" :hint="$hint" :required="$required" :optional="$optional" />
        </div>
    @elseif (in_array($type, ['single', 'choice'], true))
        <x-vdbs.forms.radio-group :name="$name" :legend="$text" :options="$options" :hint="$hint" :required="$required" :optional="$optional" />
    @elseif ($type === 'multi' && $display === 'dropdown')
        <x-vdbs.forms.multi-select :name="$name" :label="$text" :options="$options" :searchable="true" :hint="$hint" :required="$required" :optional="$optional" />
    @elseif ($type === 'multi')
        <x-vdbs.forms.checkbox-group :name="$name" :legend="$text" :options="$options" :hint="$hint" :required="$required" :optional="$optional" />
    @endif
</div>
