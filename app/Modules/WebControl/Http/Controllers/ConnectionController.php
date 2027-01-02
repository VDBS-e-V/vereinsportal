<?php

namespace App\Modules\WebControl\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\WebControl\Http\Requests\HeaderLinkRequest;
use App\Modules\WebControl\Models\HeaderLink;
use App\Modules\WebControl\Support\WebAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Externe Anbindungen (z. B. Nextcloud, Moodle): erscheinen in Zeile 1 neben den Bereichen. Gespeichert in web_header_links.
 * Verwaltet werden sie unter „Bereiche“, weil sie dort als Bereichs-Einträge stehen.
 */
class ConnectionController extends Controller
{
    public function create(): View
    {
        return view('web-control.connections.form', [
            'link' => new HeaderLink(['position' => 0, 'active' => true]),
            'title' => 'Neue Anbindung',
            'action' => route('web-control.areas.connections.store'),
            'method' => 'post',
        ]);
    }

    public function store(HeaderLinkRequest $request): RedirectResponse
    {
        $link = HeaderLink::create($request->payload());

        WebAudit::changed($request->user(), 'Anbindungen', 'angelegt', $link->label);

        return redirect()->route('web-control.areas.index')->with('success', 'Die Anbindung „'.$link->label.'“ wurde angelegt.');
    }

    public function edit(HeaderLink $link): View
    {
        return view('web-control.connections.form', [
            'link' => $link,
            'title' => 'Anbindung bearbeiten',
            'action' => route('web-control.areas.connections.update', $link),
            'method' => 'put',
        ]);
    }

    public function update(HeaderLinkRequest $request, HeaderLink $link): RedirectResponse
    {
        $link->update($request->payload());

        WebAudit::changed($request->user(), 'Anbindungen', 'geändert', $link->label);

        return redirect()->route('web-control.areas.index')->with('success', 'Die Anbindung „'.$link->label.'“ wurde gespeichert.');
    }

    public function destroy(Request $request, HeaderLink $link): RedirectResponse
    {
        $label = $link->label;
        $link->delete();

        WebAudit::changed($request->user(), 'Anbindungen', 'gelöscht', $label);

        return redirect()->route('web-control.areas.index')->with('success', 'Die Anbindung „'.$label.'“ wurde gelöscht.');
    }
}
