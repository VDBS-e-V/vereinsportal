<?php

namespace App\Modules\Membership\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Enums\AuditEvent;
use App\Modules\Audit\Support\AuditLog;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Services\MembershipImporter;
use App\Modules\Membership\Services\MembershipList;
use App\Support\CsvCell;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Mitgliedschaften (Bereich Vorstand): Import aus einer CSV-Datei mit Vorschau und Export der Liste als CSV. */
class MembershipTransferController extends Controller
{
    private const STATUSES = ['requested', 'active', 'ending', 'ended', 'rejected'];

    private const SORTS = ['name', 'requested_on', 'starts_on', 'ends_on'];

    public function __construct(
        private readonly MembershipImporter $importer,
        private readonly MembershipList $list,
    ) {}

    public function importForm(): View
    {
        return view('membership.import', ['preview' => null, 'list' => '']);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            foreach (MembershipImporter::template() as $row) {
                fputcsv($out, $row, ';', '"', '\\');
            }

            fclose($out);
        }, 'mitgliedschaften-vorlage.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'list' => ['nullable', 'string', 'max:2000000'],
        ]);

        $list = $request->file('file') !== null
            ? (string) file_get_contents($request->file('file')->getRealPath())
            : trim((string) ($data['list'] ?? ''));

        if (trim($list) === '') {
            return back()->withInput()->withErrors(['list' => 'Bitte lade eine Datei hoch oder fügen Sie die Liste ein.']);
        }

        return view('membership.import', ['preview' => $this->importer->preview($list), 'list' => $list]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(
            ['list' => ['required', 'string', 'max:2000000']],
            ['list.required' => 'Es fehlt die Liste. Bitte starten Sie von vorn.'],
        );

        $result = $this->importer->import((string) $request->input('list'), $request->user());

        if ($result['errors'] !== []) {
            return redirect()->route('membership.import')->with('import_errors', array_slice($result['errors'], 0, 50))->with('import_error_count', count($result['errors']));
        }

        return redirect()->route('membership.index')->with('success', "{$result['count']} Mitgliedschaften wurden importiert.");
    }

    /** Exportiert die Liste mit den gewählten Filtern und der Sortierung (wie auf der Übersicht). */
    public function export(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), self::STATUSES, true) ? (string) $request->query('status') : null;
        $sort = in_array($request->query('sort'), self::SORTS, true) ? (string) $request->query('sort') : 'name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $memberships = $this->list->query($search, $status, $sort, $direction)->get();

        AuditLog::record(AuditEvent::MembershipsExported, $request->user(), null, ['anzahl' => $memberships->count()]);

        return response()->streamDownload(function () use ($memberships): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8-Kennzeichen, damit Excel Umlaute richtig zeigt
            fputcsv($out, ['Vorname', 'Nachname', 'Geburtsdatum', 'E-Mail', 'Status', 'Antrag am', 'Mitglied seit', 'Austritt zum', 'Quelle'], ';');

            /** @var Membership $membership */
            foreach ($memberships as $membership) {
                fputcsv($out, array_map([CsvCell::class, 'safe'], [
                    $membership->person?->first_name ?? $membership->first_name,
                    $membership->person?->last_name ?? $membership->last_name,
                    ($membership->person?->birth_date ?? $membership->birth_date)?->format('d.m.Y') ?? '',
                    $membership->contactEmail() ?? '',
                    $membership->effectiveStatus()->label(),
                    $membership->requested_on?->format('d.m.Y') ?? '',
                    $membership->starts_on?->format('d.m.Y') ?? '',
                    $membership->ends_on?->format('d.m.Y') ?? '',
                    $membership->source === 'online' ? 'Online-Antrag' : 'Manuell',
                ]), ';');
            }

            fclose($out);
        }, 'mitgliedschaften-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
