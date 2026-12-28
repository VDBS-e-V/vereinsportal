@php
    $crumbs = [['label' => 'Start', 'href' => route('home')], ['label' => 'Koordination'], ['label' => 'Feedbackformulare']];
    $groups = collect($audiences)->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label, 'forms' => $forms->where('audience', $key)->values()]);
@endphp
<x-layouts.app title="Feedbackformulare" width="wide">
    <x-vdbs.layout.page-header title="Feedbackformulare" lead="Drei Gruppen: Schüler:innen (SuS), Lehrkräfte (LuL) und Teamende. Jede Gruppe hat mehrere Varianten; je Seminar wählt man die passende aus. Änderungen gelten für Links, die danach angelegt werden." :breadcrumb="$crumbs">
        <x-slot:actions>
            <x-vdbs.actions.button variant="secondary" :href="route('feedback-forms.import')" icon="upload">Variante importieren</x-vdbs.actions.button>
        </x-slot:actions>
    </x-vdbs.layout.page-header>

    @error('active')
        <x-vdbs.feedback.alert variant="error">{{ $message }}</x-vdbs.feedback.alert>
    @enderror

    @foreach ($groups as $group)
        <section aria-labelledby="group-{{ $group['key'] }}" style="margin-bottom:var(--space-10)">
            <div style="display:flex;justify-content:space-between;align-items:baseline;gap:var(--space-4);flex-wrap:wrap;margin-bottom:var(--space-4)">
                <h2 id="group-{{ $group['key'] }}" style="font-size:var(--font-size-h3);margin:0">{{ $group['label'] }}</h2>
                <x-vdbs.actions.button size="s" variant="secondary" icon="download" :href="route('feedback-forms.group.export', $group['key'])">Alle Varianten exportieren</x-vdbs.actions.button>
            </div>

            @if ($group['forms']->isEmpty())
                <p>Noch keine Variante für diese Gruppe.</p>
            @else
                <x-vdbs.data.table :caption="'Varianten: '.$group['label']" :columns="[['key' => 'title', 'label' => 'Variante'], ['key' => 'q', 'label' => 'Fragen'], ['key' => 'v', 'label' => 'Fassung'], ['key' => 'state', 'label' => 'Status'], ['key' => 'actions', 'label' => 'Aktionen']]">
                    @foreach ($group['forms'] as $form)
                        <tr>
                            <td><strong>{{ $form->title }}</strong></td>
                            <td>{{ count($form->questions) }}</td>
                            <td>{{ $form->version }}</td>
                            <td>
                                <x-vdbs.data.badge :tone="$form->active ? 'success' : 'neutral'">{{ $form->active ? 'aktiv' : 'aus' }}</x-vdbs.data.badge>
                            </td>
                            <td style="white-space:nowrap">
                                <x-vdbs.actions.button size="s" variant="text" :href="route('feedback-forms.questions', $form)">Bearbeiten</x-vdbs.actions.button>
                                <x-vdbs.actions.button size="s" variant="text" :href="route('feedback-forms.preview', $form)">Vorschau</x-vdbs.actions.button>
                                <details style="display:inline-block;position:relative">
                                    <summary style="cursor:pointer;font-size:var(--font-size-small);color:var(--text-link);list-style:none">Mehr</summary>
                                    <div style="position:absolute;right:0;z-index:2;background:var(--bg-surface);border:1px solid var(--border-default);padding:var(--space-3);display:grid;gap:var(--space-2);min-width:12rem">
                                        <a href="{{ route('feedback-forms.export', $form) }}" style="color:var(--text-link)">Als Datei exportieren</a>
                                        <form method="post" action="{{ route('feedback-forms.toggle', $form) }}">@csrf
                                            <button type="submit" style="background:none;border:0;padding:0;cursor:pointer;font:inherit;color:var(--text-link)">{{ $form->active ? 'Ausschalten' : 'Einschalten' }}</button>
                                        </form>
                                        <span class="vdbs-hint" style="font-size:var(--font-size-small)">{{ $form->active ? 'Ausgeschaltet verschwindet die Variante nur aus der Auswahl. Bestehende Links laufen weiter.' : 'Eingeschaltet steht die Variante wieder zur Auswahl.' }}</span>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                </x-vdbs.data.table>
            @endif

            @if ($group['forms']->isNotEmpty())
                <form method="post" action="{{ route('feedback-forms.variant.store', $group['forms']->first()) }}" style="margin-top:var(--space-4);display:flex;gap:var(--space-3);align-items:flex-end;flex-wrap:wrap">@csrf
                    <div style="min-width:16rem;flex:1">
                        <x-vdbs.forms.input name="title" label="Neue Variante für {{ $group['label'] }}" :required="true" maxlength="200" placeholder="z. B. Kurzfassung" hint="Kopie der Fragen der ersten Variante dieser Gruppe. Danach können Sie alles ändern." />
                    </div>
                    <x-vdbs.actions.button type="submit" variant="secondary" icon="plus">Variante anlegen</x-vdbs.actions.button>
                </form>
            @endif
        </section>
    @endforeach
</x-layouts.app>
