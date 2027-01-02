<?php

namespace App\Modules\WebControl\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\WebControl\Http\Requests\MenuRequest;
use App\Modules\WebControl\Services\WebMenu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Footer = das Menü im Fußbereich. Oberste Einträge sind die Spalten (Überschriften), darunter die Links. Gleicher Editor wie
 * Headers; Spalten ohne Links erscheinen im Portal nicht.
 */
class FooterMenuController extends Controller
{
    public function __construct(private readonly WebMenu $menus) {}

    public function edit(): View
    {
        return view('web-control.menu-editor', [
            'title' => 'Footer',
            'heading' => 'Footer',
            'lead' => 'Die Spalten des Fußbereichs. Jede oberste Zeile ist eine Spalte (Überschrift); die Links darunter sind ihre Untereinträge. Eine Spalte ohne Links erscheint im Portal nicht. Ein Link mit Seite übernimmt die Berechtigung dieser Seite.',
            'crumbs' => [['label' => 'Start', 'href' => route('home')], ['label' => 'Admins', 'href' => route('admins.home')], ['label' => 'Web Controll', 'href' => route('web-control.headers.index')], ['label' => 'Footer']],
            'action' => route('web-control.footer.update'),
            'back' => ['label' => 'Zurück zu Web Controll', 'href' => route('web-control.headers.index')],
            'rows' => $this->menus->editorRows(WebMenu::FOOTER),
            'targets' => WebMenu::targets(),
        ]);
    }

    public function update(MenuRequest $request): RedirectResponse
    {
        $this->menus->replace(WebMenu::FOOTER, $request->rows(), $request->user(), 'Footer');

        return redirect()->route('web-control.footer.edit')->with('success', 'Der Footer wurde gespeichert.');
    }
}
