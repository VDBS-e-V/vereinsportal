<?php

namespace App\Modules\Membership\Services;

use App\Modules\Access\Models\User;
use App\Modules\Audit\Enums\AuditEvent;
use App\Modules\Audit\Support\AuditLog;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Import bestehender Mitgliedschaften aus einer CSV-Datei (Bereich Vorstand). Ohne Beitrittsdatum entsteht ein Antrag,
 * mit Beitrittsdatum eine aufgenommene Mitgliedschaft, mit Austrittsdatum zusätzlich der eingetragene Austritt.
 * Es gibt keine digitale Person und kein Konto (wie bei der manuellen Erfassung); Dokumente werden später einzeln hochgeladen.
 * Zuerst gibt es eine Vorschau (nichts wird gespeichert), danach den Import: alles oder nichts. Dubletten sind Fehler.
 */
final class MembershipImporter
{
    public const MAX_ROWS = 2000;

    /** Spaltenname (kleingeschrieben) => Feld */
    private const HEADERS = [
        'vorname' => 'first_name',
        'nachname' => 'last_name',
        'geburtsdatum' => 'birth_date',
        'e-mail' => 'email',
        'email' => 'email',
        'beitritt' => 'starts_on',
        'austritt' => 'ends_on',
        'notiz' => 'comment',
    ];

    public function __construct(private readonly Memberships $memberships) {}

    /** @return list<list<string>> Vorlage für den Download */
    public static function template(): array
    {
        return [
            ['Vorname', 'Nachname', 'Geburtsdatum', 'E-Mail', 'Beitritt', 'Austritt', 'Notiz'],
            ['Beispiel', 'Person', '01.02.1980', 'beispiel@example.org', '01.01.2020', '', 'Altbestand'],
        ];
    }

    /**
     * Prüft die Liste, ohne etwas zu speichern.
     *
     * @return array{rows: list<array<string, mixed>>, counts: array<string, int>, errors: list<string>}
     */
    public function preview(string $contents): array
    {
        $parsed = $this->parse($contents);

        if (isset($parsed['error'])) {
            return ['rows' => [], 'counts' => $this->emptyCounts(), 'errors' => [$parsed['error']]];
        }

        $rows = [];
        $errors = [];
        $counts = $this->emptyCounts();
        $seen = [];

        foreach ($parsed['rows'] as $line => $raw) {
            $interpreted = $this->interpret($raw);

            if (isset($interpreted['error'])) {
                $row = ['line' => $line, 'name' => trim($raw['first_name'].' '.$raw['last_name']), 'status' => 'error', 'message' => $interpreted['error']];
                $errors[] = "Zeile {$line}: {$interpreted['error']}";
                $counts['errors']++;
                $rows[] = $row;

                continue;
            }

            $identity = $interpreted['identity'];
            $keys = $this->keys($identity);
            $problem = null;

            foreach ($keys as $key) {
                if (isset($seen[$key])) {
                    $problem = "Kommt schon in Zeile {$seen[$key]} vor";
                    break;
                }
            }

            $birth = $identity['birth_date'] !== null ? Carbon::parse($identity['birth_date']) : null;

            if ($problem === null && $this->memberships->hasOpenDuplicate($identity['first_name'], $identity['last_name'], $birth, $identity['email'])) {
                $problem = 'Für diese Person gibt es schon eine beantragte oder laufende Mitgliedschaft';
            }

            foreach ($keys as $key) {
                $seen[$key] ??= $line;
            }

            $row = [
                'line' => $line,
                'name' => $identity['first_name'].' '.$identity['last_name'],
                'birth' => $birth?->format('d.m.Y') ?? '',
                'email' => $identity['email'] ?? '',
                'starts' => $interpreted['starts']?->format('d.m.Y') ?? '',
                'ends' => $interpreted['ends']?->format('d.m.Y') ?? '',
                'identity' => $identity,
                'starts_on' => $interpreted['starts'],
                'ends_on' => $interpreted['ends'],
                'comment' => $interpreted['comment'],
            ];

            if ($problem !== null) {
                $row['status'] = 'error';
                $row['message'] = $problem;
                $errors[] = "Zeile {$line}: {$problem}.";
                $counts['errors']++;
            } else {
                $row['status'] = 'new';
                $row['message'] = $interpreted['starts'] !== null ? 'Aufnahme zum Beitrittsdatum' : 'Antrag';
                $counts[$interpreted['starts'] !== null ? 'admitted' : 'requested']++;
                $counts['new']++;
            }

            $rows[] = $row;
        }

        $counts['total'] = count($rows);

        return ['rows' => $rows, 'counts' => $counts, 'errors' => $errors];
    }

    /**
     * @return array{count: int, errors: list<string>}
     */
    public function import(string $contents, User $by): array
    {
        $preview = $this->preview($contents);

        if ($preview['errors'] !== []) {
            return ['count' => 0, 'errors' => $preview['errors']];
        }

        try {
            DB::transaction(function () use ($preview, $by): void {
                foreach ($preview['rows'] as $row) {
                    $membership = $this->memberships->register($row['identity'], $by, $row['starts_on'], $row['comment']);

                    if ($row['ends_on'] !== null) {
                        $this->memberships->terminate($membership, $row['ends_on'], $by);
                    }
                }
            });
        } catch (DomainException $exception) {
            return ['count' => 0, 'errors' => [$exception->getMessage()]];
        }

        AuditLog::record(AuditEvent::MembershipsImported, $by, null, ['anzahl' => $preview['counts']['new']]);

        return ['count' => $preview['counts']['new'], 'errors' => []];
    }

    /** @return array<string, int> */
    private function emptyCounts(): array
    {
        return ['total' => 0, 'new' => 0, 'admitted' => 0, 'requested' => 0, 'errors' => 0];
    }

    /**
     * Prüft die Angaben einer Zeile.
     *
     * @param  array<string, string>  $raw
     * @return array{identity: array{first_name: string, last_name: string, birth_date: ?string, email: ?string}, starts: ?Carbon, ends: ?Carbon, comment: ?string}|array{error: string}
     */
    private function interpret(array $raw): array
    {
        $first = trim($raw['first_name']);
        $last = trim($raw['last_name']);

        if ($first === '' || $last === '') {
            return ['error' => 'Vorname und Nachname sind Pflicht'];
        }

        if (mb_strlen($first) > 100 || mb_strlen($last) > 100) {
            return ['error' => 'Vorname oder Nachname ist zu lang (höchstens 100 Zeichen)'];
        }

        $email = mb_strtolower(trim($raw['email']));

        if ($email !== '' && (mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
            return ['error' => "Ungültige E-Mail-Adresse „{$raw['email']}“"];
        }

        $birth = $this->date($raw['birth_date']);

        if ($birth === false || ($birth !== null && ($birth->gte(today()) || $birth->lt(Carbon::create(1900, 1, 1))))) {
            return ['error' => 'Das Geburtsdatum ist ungültig (Format TT.MM.JJJJ)'];
        }

        $starts = $this->date($raw['starts_on']);

        if ($starts === false || ($starts !== null && ($starts->lt(Carbon::create(1950, 1, 1)) || $starts->gt(now()->addYear())))) {
            return ['error' => 'Das Beitrittsdatum ist ungültig (Format TT.MM.JJJJ)'];
        }

        $ends = $this->date($raw['ends_on']);

        if ($ends === false) {
            return ['error' => 'Das Austrittsdatum ist ungültig (Format TT.MM.JJJJ)'];
        }

        if ($ends !== null && $starts === null) {
            return ['error' => 'Ein Austritt braucht ein Beitrittsdatum'];
        }

        if ($ends !== null && $ends->lt($starts)) {
            return ['error' => 'Das Austrittsdatum liegt vor dem Beitritt'];
        }

        if (mb_strlen($raw['comment']) > 1000) {
            return ['error' => 'Die Notiz ist zu lang (höchstens 1000 Zeichen)'];
        }

        return [
            'identity' => ['first_name' => $first, 'last_name' => $last, 'birth_date' => $birth?->toDateString(), 'email' => $email !== '' ? $email : null],
            'starts' => $starts,
            'ends' => $ends,
            'comment' => filled($raw['comment']) ? trim($raw['comment']) : null,
        ];
    }

    /**
     * Schlüssel für die Dublettenprüfung innerhalb der Liste: Name mit Geburtsdatum und E-Mail-Adresse, jeweils wenn vorhanden.
     *
     * @param  array{first_name: string, last_name: string, birth_date: ?string, email: ?string}  $identity
     * @return list<string>
     */
    private function keys(array $identity): array
    {
        $keys = [];

        if ($identity['birth_date'] !== null) {
            $keys[] = 'n:'.mb_strtolower($identity['first_name']).'|'.mb_strtolower($identity['last_name']).'|'.$identity['birth_date'];
        }

        if ($identity['email'] !== null) {
            $keys[] = 'e:'.$identity['email'];
        }

        return $keys;
    }

    /** Leer: null. Gültiges Datum (TT.MM.JJJJ oder JJJJ-MM-TT): Carbon. Sonst: false. */
    private function date(string $value): Carbon|false|null
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        foreach (['d.m.Y', 'Y-m-d'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);

            if ($date !== false && $date->format($format) === $value) {
                return Carbon::instance($date)->startOfDay();
            }
        }

        return false;
    }

    /**
     * Liest CSV mit Kopfzeile (Pflicht: Vorname, Nachname). Trennzeichen ; oder , wird erkannt.
     *
     * @return array{rows: array<int, array<string, string>>}|array{error: string}
     */
    private function parse(string $contents): array
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;

        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
        }

        $contents = trim($contents);

        if ($contents === '') {
            return ['error' => 'Die Liste ist leer.'];
        }

        $firstLine = strtok($contents, "\n") ?: '';
        $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $contents);
        rewind($handle);

        $line = 0;
        $fields = null;
        $rows = [];

        while (($record = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            $line++;

            if ($record === [null] || count(array_filter($record, fn ($cell): bool => trim((string) $cell) !== '')) === 0) {
                continue;
            }

            if ($fields === null) {
                $fields = [];

                foreach (array_map(fn ($title): string => mb_strtolower(trim((string) $title)), $record) as $index => $title) {
                    if ($title === '') {
                        continue;
                    }

                    if (! isset(self::HEADERS[$title])) {
                        fclose($handle);

                        return ['error' => 'Unbekannte Spalte „'.trim((string) $record[$index]).'“. Erlaubt sind Vorname, Nachname, Geburtsdatum, E-Mail, Beitritt, Austritt und Notiz. Lade die Vorlage herunter.'];
                    }

                    $fields[self::HEADERS[$title]] = $index;
                }

                if (! isset($fields['first_name'], $fields['last_name'])) {
                    fclose($handle);

                    return ['error' => 'Die Spalten Vorname und Nachname fehlen. Lade die Vorlage herunter.'];
                }

                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);

                return ['error' => 'Die Liste enthält mehr als '.self::MAX_ROWS.' Mitgliedschaften. Bitte teilen Sie sie auf.'];
            }

            $row = [];

            foreach (['first_name', 'last_name', 'birth_date', 'email', 'starts_on', 'ends_on', 'comment'] as $field) {
                $row[$field] = isset($fields[$field]) ? trim((string) ($record[$fields[$field]] ?? '')) : '';
            }

            $rows[$line] = $row;
        }

        fclose($handle);

        return $rows === [] ? ['error' => 'Die Liste enthält keine Mitgliedschaften.'] : ['rows' => $rows];
    }
}
