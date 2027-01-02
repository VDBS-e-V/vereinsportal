<?php

namespace App\Modules\WebControl\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\WebControl\Http\Requests\MenuRequest;
use App\Modules\WebControl\Models\MenuItem;
use App\Modules\WebControl\Services\WebMenu;
use App\Support\PortalAreas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Headers = die Menüs im Kopfbereich (Zeile 2), je Menübereich ein Menü. Liste aller Menübereiche, je Bereich ein Editor mit
 * Einträgen, Ebenen, Bezeichnung, Ziel und Reihenfolge (Ziehen oder Schaltflächen).
 */
class HeaderMenuController extends Controller
{
    public function __construct(private readonly WebMenu $menus) {}

    public function index(): View
    {
        $counts = MenuItem::query()->selectRaw('area, count(*) as total')->groupBy('area')->pluck('total', 'area');

        $areas = collect(PortalAreas::cases())->map(fn (PortalAreas $area): array => [
            'key' => $area->value,
            'label' => $area->label(),
            'count' => (int) ($counts[$area->value] ?? 0),
        ])->values();

        return view('web-control.headers.index', ['areas' => $areas]);
    }

    public function edit(string $area): View
    {
        $menu = $this->area($area);

        return view('web-control.menu-editor', [
            'title' => 'Headers – '.$menu->label(),
            'heading' => 'Menü „'.$menu->label().'“',
            'lead' => 'Die Einträge dieses Menüs in Anzeigereihenfolge. Ein Untereintrag gehört zum Eintrag darüber. Ziehen Sie an ⋮⋮ oder nutze die Schaltflächen unter jedem Eintrag. Ein Eintrag mit Seite übernimmt die Berechtigung dieser Seite; ein Sammelpunkt führt zu seinem ersten sichtbaren Untereintrag.',
            'crumbs' => [['label' => 'Start', 'href' => route('home')], ['label' => 'Admins', 'href' => route('admins.home')], ['label' => 'Web Controll', 'href' => route('web-control.headers.index')], ['label' => 'Headers', 'href' => route('web-control.headers.index')], ['label' => $menu->label()]],
            'action' => route('web-control.headers.update', $menu->value),
            'back' => ['label' => 'Zurück zu Headers', 'href' => route('web-control.headers.index')],
            'rows' => $this->menus->editorRows($menu->value),
            'targets' => WebMenu::targets(),
        ]);
    }

    public function update(MenuRequest $request, string $area): RedirectResponse
    {
        $menu = $this->area($area);

        $this->menus->replace($menu->value, $request->rows(), $request->user(), 'Headers: '.$menu->label());

        return redirect()->route('web-control.headers.edit', $menu->value)
            ->with('success', 'Das Menü „'.$menu->label().'“ wurde gespeichert.');
    }

    private function area(string $area): PortalAreas
    {
        return PortalAreas::tryFrom($area) ?? abort(404);
    }
}
