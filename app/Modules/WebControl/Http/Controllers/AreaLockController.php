<?php

namespace App\Modules\WebControl\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\WebControl\Http\Requests\AreaLockRequest;
use App\Modules\WebControl\Models\HeaderLink;
use App\Modules\WebControl\Models\WebLock;
use App\Modules\WebControl\Services\WebLocks;
use App\Modules\WebControl\Support\LockCatalog;
use App\Modules\WebControl\Support\WebAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Bereiche und einzelne Seiten sperren: gesperrte Einträge sind für alle außer der Administration nicht erreichbar. */
class AreaLockController extends Controller
{
    public function __construct(private readonly WebLocks $locks) {}

    public function index(): View
    {
        $lockedAreas = $this->locks->lockedAreaKeys();

        $areas = collect(LockCatalog::areas())->map(fn (string $label, string $key): array => [
            'key' => $key,
            'label' => $label,
            'locked' => in_array($key, $lockedAreas, true),
        ])->values();

        $lockedPages = $this->locks->lockedPageKeys();

        $pages = collect(LockCatalog::pages())
            ->map(fn (array $page): array => [...$page, 'locked' => in_array($page['key'], $lockedPages, true)])
            ->groupBy('area');

        return view('web-control.areas', [
            'areas' => $areas,
            'pages' => $pages,
            'connections' => HeaderLink::query()->ordered()->get(),
        ]);
    }

    public function update(AreaLockRequest $request): RedirectResponse
    {
        $kind = (string) $request->validated('kind');
        $key = (string) $request->validated('key');
        $locked = $request->boolean('locked');

        if ($locked) {
            WebLock::query()->firstOrCreate(['kind' => $kind, 'key' => $key], ['locked_by' => $request->user()?->id]);
        } else {
            WebLock::query()->where('kind', $kind)->where('key', $key)->delete();
        }

        $label = $kind === WebLock::KIND_AREA ? LockCatalog::areas()[$key] : LockCatalog::pages()[$key]['label'];
        WebAudit::changed($request->user(), $kind === WebLock::KIND_AREA ? 'Bereich' : 'Menüpunkt', $locked ? 'gesperrt' : 'freigegeben', $label);

        return redirect()->route('web-control.areas.index')->with('success', '„'.$label.($locked ? '“ wurde gesperrt.' : '“ wurde freigegeben.'));
    }
}
