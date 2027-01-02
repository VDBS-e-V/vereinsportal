<?php

namespace App\Modules\WebControl\Services;

use App\Modules\Access\Models\User;
use App\Modules\WebControl\Models\MenuItem;
use App\Modules\WebControl\Support\WebAudit;
use App\Support\PortalNavigation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menüs aus der Datenbank (Web Controll → Headers und Footer).
 *
 * Ein Menü hat einen Schlüssel: der Wert eines Menübereichs (PortalAreas, Kopfbereich) oder FOOTER (Fußbereich). Der Baum hat
 * zwei Ebenen. Ein Eintrag mit Seite übernimmt Berechtigung und Routenmuster aus dem Katalog; eine Seite, die im Katalog nicht
 * (mehr) existiert, wird nicht angezeigt. Inaktive Einträge (mit ihren Untereinträgen) erscheinen nicht.
 *
 * Im Fußbereich sind die obersten Einträge die Spalten (Überschriften, Sammelpunkte); die Links stehen darunter.
 *
 * Die Ebene wird beim Speichern aus der Reihenfolge abgeleitet: eine Zeile mit Tiefe 1 gehört zur letzten Zeile mit Tiefe 0
 * darüber; ohne eine solche Zeile wird sie zur obersten Ebene.
 */
final class WebMenu
{
    public const FOOTER = 'footer';

    public const GROUP = 'group';

    public const EXTERNAL = 'external';

    public const ROUTE_PREFIX = 'route:';

    /** @var array<string, list<array<string, mixed>>> */
    private array $trees = [];

    /**
     * Knoten im Format von PortalNavigation::pages (label, route, fragment, match, can, unless, group, url, children).
     * Nur aktive Einträge.
     *
     * @return list<array<string, mixed>>
     */
    public function tree(string $key): array
    {
        return $this->trees[$key] ??= $this->nodes($this->byParent($key), 0);
    }

    /**
     * Zeilen für den Editor in Anzeigereihenfolge: jede mit Kennung, Tiefe (0 oder 1), Bezeichnung und Ziel. Auch inaktive.
     *
     * @return list<array{id: int, depth: int, label: string, target: string, url: ?string, group: bool, active: bool}>
     */
    public function editorRows(string $key): array
    {
        $byParent = $this->byParent($key);

        $rows = [];

        foreach ($byParent->get(0, collect()) as $top) {
            $rows[] = $this->editorRow($top, 0);

            foreach ($byParent->get($top->id, collect()) as $child) {
                $rows[] = $this->editorRow($child, 1);
            }
        }

        return $rows;
    }

    /**
     * Zulässige Ziele für den Editor: Seiten des Katalogs (ohne Web Controll selbst), je mit Bezeichnung und Bereich.
     *
     * @return array<string, array{label: string, area: string}> Zielwert => Anzeige
     */
    public static function targets(): array
    {
        $targets = [];

        foreach (PortalNavigation::pagesFlat() as $page) {
            $route = (string) $page['route'];

            if (str_starts_with($route, 'web-control.')) {
                continue;
            }

            $value = self::ROUTE_PREFIX.$route.(isset($page['fragment']) ? '#'.$page['fragment'] : '');
            $targets[$value] ??= ['label' => $page['label'], 'area' => $page['area']];
        }

        return $targets;
    }

    /**
     * Ersetzt alle Einträge eines Menüs durch die übermittelten Zeilen (Reihenfolge = Anzeigereihenfolge).
     *
     * @param  list<array{id: ?int, depth: int, label: string, target: string, url: ?string, active: bool}>  $rows
     */
    public function replace(string $key, array $rows, ?User $actor, string $label): void
    {
        $existing = $this->items($key)->keyBy('id');

        // Ebenen festlegen: Tiefe 1 nur unter einer obersten Zeile; sonst wird die Zeile oberste Ebene.
        $groups = [];

        foreach ($rows as $row) {
            if ($row['depth'] === 1 && $groups !== []) {
                $groups[array_key_last($groups)]['children'][] = $row;
            } else {
                $groups[] = ['row' => $row, 'children' => []];
            }
        }

        DB::transaction(function () use ($key, $groups, $existing): void {
            $keep = [];

            foreach ($groups as $group) {
                $keep[] = $group['row']['id'];
                array_push($keep, ...array_map(fn (array $child): ?int => $child['id'], $group['children']));
            }

            $keep = array_values(array_filter($keep));

            // Behaltene Einträge zuerst lösen: Löschen eines alten Elternteils darf sie nicht mitreißen (Fremdschlüssel-Cascade).
            MenuItem::query()->whereIn('id', $keep)->update(['parent_id' => null]);
            $existing->except($keep)->each(fn (MenuItem $item) => $item->delete());

            // Neu laden: die Modelle oben kennen den alten Elternteil noch; ohne Neuladen würde ein unveränderter Elternteil nicht geschrieben.
            $current = MenuItem::query()->where('area', $key)->get()->keyBy('id');

            foreach ($groups as $position => $group) {
                $parent = $this->store($key, $group['row'], null, $position, $current);

                foreach ($group['children'] as $childPosition => $child) {
                    $this->store($key, $child, $parent->id, $childPosition, $current);
                }
            }
        });

        unset($this->trees[$key]);

        WebAudit::changed($actor, $label, 'gespeichert');
    }

    /** @param  Collection<int, MenuItem>  $existing */
    private function store(string $key, array $row, ?int $parentId, int $position, Collection $existing): MenuItem
    {
        $item = $row['id'] !== null ? $existing->get($row['id']) : null;
        $item ??= new MenuItem(['area' => $key]);

        [$route, $fragment] = self::splitTarget($row['target']);
        $wasGroup = $item->exists && $item->isGroup();

        $item->fill([
            'area' => $key,
            'parent_id' => $parentId,
            'position' => $position,
            'label' => $row['label'],
            'route' => $route,
            'fragment' => $fragment,
            'url' => $row['target'] === self::EXTERNAL ? $row['url'] : null,
            // Berechtigung eines Sammelpunkts bleibt erhalten, solange er ein Sammelpunkt ist.
            'hidden_if' => ($row['target'] === self::GROUP && $wasGroup) ? $item->hidden_if : null,
            'active' => $row['active'],
        ]);
        $item->save();

        return $item;
    }

    /** @return array{0: ?string, 1: ?string} Route und Anker; beide null für Sammelpunkt und externe Adresse. */
    public static function splitTarget(string $target): array
    {
        if (! str_starts_with($target, self::ROUTE_PREFIX)) {
            return [null, null];
        }

        $value = substr($target, strlen(self::ROUTE_PREFIX));

        return str_contains($value, '#')
            ? [strstr($value, '#', true), substr(strstr($value, '#'), 1)]
            : [$value, null];
    }

    /** @return Collection<int, MenuItem> */
    private function items(string $key): Collection
    {
        return MenuItem::query()->where('area', $key)->ordered()->get();
    }

    /** @return Collection<int, Collection<int, MenuItem>> */
    private function byParent(string $key): Collection
    {
        return $this->items($key)->groupBy(fn (MenuItem $item): int => $item->parent_id ?? 0);
    }

    /**
     * @param  Collection<int, Collection<int, MenuItem>>  $byParent
     * @return list<array<string, mixed>>
     */
    private function nodes(Collection $byParent, int $parentId): array
    {
        $nodes = [];

        foreach ($byParent->get($parentId, collect()) as $item) {
            if (! $item->active) {
                continue;
            }

            $children = $this->nodes($byParent, $item->id);

            if ($item->isGroup()) {
                $nodes[] = ['label' => $item->label, 'group' => true, 'unless' => $item->hidden_if, 'children' => $children];

                continue;
            }

            if ($item->url !== null) {
                $nodes[] = ['label' => $item->label, 'url' => $item->url, 'group' => false, 'children' => $children];

                continue;
            }

            $definition = PortalNavigation::routeDefinition((string) $item->route);

            // Seite nicht (mehr) im Katalog: nicht anzeigen, damit kein toter Link entsteht.
            if ($definition === null) {
                continue;
            }

            $nodes[] = [
                'label' => $item->label,
                'route' => $item->route,
                'fragment' => $item->fragment,
                'match' => $item->fragment !== null ? null : $definition['match'],
                'can' => $definition['can'],
                'unless' => $definition['unless'],
                'group' => false,
                'children' => $children,
            ];
        }

        return $nodes;
    }

    /** @return array<string, mixed> */
    private function editorRow(MenuItem $item, int $depth): array
    {
        $target = match (true) {
            $item->isGroup() => self::GROUP,
            $item->url !== null => self::EXTERNAL,
            default => self::ROUTE_PREFIX.$item->route.($item->fragment !== null ? '#'.$item->fragment : ''),
        };

        return [
            'id' => $item->id,
            'depth' => $depth,
            'label' => $item->label,
            'target' => $target,
            'url' => $item->url,
            'group' => $item->isGroup(),
            'active' => $item->active,
        ];
    }
}
