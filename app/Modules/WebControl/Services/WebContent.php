<?php

namespace App\Modules\WebControl\Services;

use App\Modules\Access\Models\User;
use App\Modules\WebControl\Models\HeaderLink;
use Illuminate\Support\Collection;

/** Inhalte für Kopf- und Fußbereich aus der Datenbank (nur aktive Einträge, in der Reihenfolge der Position). */
final class WebContent
{
    /** @return Collection<int, array{label: string, url: string}> */
    public function headerLinks(): Collection
    {
        return HeaderLink::query()->where('active', true)->ordered()->get()
            ->map(fn (HeaderLink $link): array => ['label' => $link->label, 'url' => $link->url])
            ->values();
    }

    /**
     * Spalten des Fußbereichs (Menü „footer“): je oberstem Sammelpunkt eine Spalte mit ihren sichtbaren Links. Links mit Seite
     * prüfen Berechtigung und Sperren wie im Kopfbereich; Spalten ohne sichtbare Links entfallen.
     *
     * @return list<array{heading: string, links: list<array{label: string, url: string}>}>
     */
    public function footerColumns(): array
    {
        $user = auth()->user();
        $locks = app(WebLocks::class);

        $columns = [];

        foreach (app(WebMenu::class)->tree(WebMenu::FOOTER) as $column) {
            if (! $column['group']) {
                continue;
            }

            $links = [];

            foreach ($column['children'] as $link) {
                $url = $this->footerUrl($link, $user, $locks);

                if ($url !== null) {
                    $links[] = ['label' => $link['label'], 'url' => $url];
                }
            }

            if ($links !== []) {
                $columns[] = ['heading' => $column['label'], 'links' => $links];
            }
        }

        return $columns;
    }

    /** @param  array<string, mixed>  $link  Knoten aus WebMenu::tree */
    private function footerUrl(array $link, ?User $user, WebLocks $locks): ?string
    {
        if (isset($link['url'])) {
            return $link['url'];
        }

        if (isset($link['can']) && ($user === null || ! $user->can($link['can']))) {
            return null;
        }

        if (isset($link['unless']) && $user !== null && $user->can($link['unless'])) {
            return null;
        }

        if (isset($link['match']) && $locks->hidesPage($link['match'], $user)) {
            return null;
        }

        return route($link['route']).(isset($link['fragment']) ? '#'.$link['fragment'] : '');
    }
}
