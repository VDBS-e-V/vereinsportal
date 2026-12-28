@php
    $preview = $preview ?? false;

    // Aufeinanderfolgende Fragen mit demselben Gruppennamen bilden eine Seite; ungruppierte Fragen bilden zusammen eine Seite.
    $pages = [];

    foreach ($questions as $question) {
        $title = trim((string) ($question['group'] ?? ''));
        $last = count($pages) - 1;

        if ($last >= 0 && $pages[$last]['title'] === ($title !== '' ? $title : null)) {
            $pages[$last]['questions'][] = $question;
        } else {
            $pages[] = ['title' => $title !== '' ? $title : null, 'questions' => [$question]];
        }
    }

    $stepTitles = [];

    foreach ($pages as $number => $page) {
        $stepTitles[] = $page['title'] ?? 'Weitere Fragen';
    }

    $multiPage = count($pages) > 1;
@endphp
<x-layouts.app :title="$form->title" width="medium">
    <x-vdbs.layout.page-header :title="$form->title" :lead="$form->intro" />

    @if ($preview)
        <x-vdbs.feedback.alert variant="info">
            <p style="margin:0 0 var(--space-3)">Vorschau: So sehen die Antwortenden das Formular. Hier kann nichts abgeschickt werden.</p>
            <x-vdbs.actions.button variant="secondary" size="s" :href="route('feedback-forms.questions', $form)" icon="pencil">Zurück zur Bearbeitung</x-vdbs.actions.button>
        </x-vdbs.feedback.alert>
    @elseif ($link)
        <p class="vdbs-hint">{{ $link->seminar->title }} · offen bis {{ $link->closes_at->format('d.m.Y') }}</p>
    @endif

    <x-vdbs.forms.form :action="$preview ? '#' : route('feedback.store', ['token' => $token])" style="margin-top:var(--space-6)" data-vdbs-wizard>
        @unless ($preview)
            <x-vdbs.forms.bot-guard />
        @endunless

        @foreach ($pages as $number => $page)
            <div @if ($multiPage) data-vdbs-step data-vdbs-step-title="{{ $stepTitles[$number] }}" @endif>
                @if ($multiPage)
                    <x-vdbs.navigation.stepper class="vdbs-js-block" :steps="$stepTitles" :current="$number + 1" label="Teile des Formulars" />
                    <h2 style="font-size:var(--font-size-h3);margin:0 0 var(--space-6)">{{ $stepTitles[$number] }}</h2>
                @endif

                @foreach ($page['questions'] as $question)
                    @include('feedback._question', ['question' => $question])
                @endforeach

                @if ($multiPage)
                    <div class="vdbs-btn-group">
                        @if ($number > 0)
                            <x-vdbs.actions.button type="button" variant="secondary" size="m" class="vdbs-js-only" data-vdbs-step-prev>Zurück</x-vdbs.actions.button>
                        @endif
                        @if ($number < count($pages) - 1)
                            <x-vdbs.actions.button type="button" variant="primary" size="m" class="vdbs-js-only" data-vdbs-step-next>Weiter</x-vdbs.actions.button>
                        @endif
                        @if ($number === count($pages) - 1 && ! $preview)
                            <x-vdbs.actions.button type="submit" icon="send">Antworten abschicken</x-vdbs.actions.button>
                        @endif
                    </div>
                @endif
            </div>
        @endforeach

        @if (! $multiPage)
            <x-slot:actions>
                @unless ($preview)
                    <x-vdbs.actions.button type="submit" icon="send">Antworten abschicken</x-vdbs.actions.button>
                @endunless
            </x-slot:actions>
        @endif
    </x-vdbs.forms.form>

    <p class="vdbs-hint" style="margin-top:var(--space-6)">Wir speichern weder deinen Namen noch deine Adresse oder dein Gerät. Antworten werden nur zusammengefasst ausgewertet. Pflichtfragen sind mit * markiert.</p>
</x-layouts.app>
