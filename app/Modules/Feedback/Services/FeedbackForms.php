<?php

namespace App\Modules\Feedback\Services;

use App\Modules\Access\Models\User;
use App\Modules\Audit\Enums\AuditEvent;
use App\Modules\Audit\Support\AuditLog;
use App\Modules\Feedback\Models\FeedbackForm;
use App\Modules\Feedback\Models\FeedbackFormVersion;
use App\Modules\Feedback\Support\FeedbackDefaults;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Formulare laden, bearbeiten (jede Änderung erzeugt eine neue Fassung) und auf den Standard zurücksetzen. */
final class FeedbackForms
{
    private const MAX_QUESTIONS = 40;

    /** Legt die Standardformulare an, wenn sie fehlen (wiederholbar, ändert nichts Vorhandenes). */
    public function ensureDefaults(): void
    {
        foreach (FeedbackDefaults::forms() as $data) {
            if (FeedbackForm::query()->where('key', $data['key'])->exists()) {
                continue;
            }

            DB::transaction(function () use ($data): void {
                $form = FeedbackForm::query()->create($data + ['version' => 1]);
                $this->snapshot($form);
            });
        }
    }

    /** @return Collection<int, FeedbackForm> */
    public function all(): Collection
    {
        $this->ensureDefaults();

        return FeedbackForm::query()->orderBy('id')->get();
    }

    public function forAudience(string $audience): ?FeedbackForm
    {
        $this->ensureDefaults();

        return FeedbackForm::query()->where('audience', $audience)->where('active', true)->orderBy('id')->first();
    }

    public function version(int $formId, int $version): ?FeedbackFormVersion
    {
        return FeedbackFormVersion::query()->where('form_id', $formId)->where('version', $version)->first();
    }

    /**
     * Speichert Titel, Einleitung und die Fragen als neue Fassung. Fragen, die im Eingang nicht vorkommen, bleiben unverändert
     * (auch ihre Pflicht-Markierung). Neue Frage über new_type, new_text und die Angaben new_options, new_display, new_steps, new_labels.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws DomainException
     */
    public function save(FeedbackForm $form, array $input, User $by, ?string $onlyQuestion = null): FeedbackForm
    {
        $title = trim((string) ($input['title'] ?? $form->title));

        if ($title === '') {
            throw new DomainException('Bitte geben Sie dem Formular einen Titel.');
        }

        $edited = (array) ($input['q'] ?? []);
        $questions = [];

        foreach ($form->questions as $index => $question) {
            $untouched = ($onlyQuestion !== null && $question['id'] !== $onlyQuestion) || ! array_key_exists($question['id'], $edited);

            if ($untouched) {
                $question['_position'] = $index + 1;
                $questions[] = $question;

                continue;
            }

            $row = (array) $edited[$question['id']];

            if (! empty($row['remove'])) {
                continue;
            }

            $question = $this->applyQuestion($question, $row);
            $question['_position'] = (int) ($row['position'] ?? ($index + 1));
            $questions[] = $question;
        }

        usort($questions, fn (array $a, array $b): int => $a['_position'] <=> $b['_position']);
        $questions = array_map(function (array $question): array {
            unset($question['_position']);

            return $question;
        }, $questions);

        $newText = trim((string) ($input['new_text'] ?? ''));

        if ($newText !== '') {
            $newType = (string) ($input['new_type'] ?? '');

            if (! array_key_exists($newType, FeedbackDefaults::OFFERED)) {
                throw new DomainException('Bitte wählen Sie den Typ der neuen Frage.');
            }

            $new = ['id' => $this->nextId($form, $questions), 'type' => $newType, 'text' => Str::limit($newText, 300, ''), 'hint' => '', 'required' => false];
            $questions[] = $this->applyQuestion($new, [
                'options' => $input['new_options'] ?? "Antwort 1\nAntwort 2",
                'display' => (string) ($input['new_display'] ?? 'list'),
                'steps' => (int) ($input['new_steps'] ?? 5),
                'labels' => (string) ($input['new_labels'] ?? ''),
                'group' => (string) ($input['new_group'] ?? ''),
            ]);
        }

        if ($questions === []) {
            throw new DomainException('Ein Formular braucht mindestens eine Frage.');
        }

        if (count($questions) > self::MAX_QUESTIONS) {
            throw new DomainException('Ein Formular darf höchstens '.self::MAX_QUESTIONS.' Fragen haben.');
        }

        return DB::transaction(function () use ($form, $title, $input, $questions, $by): FeedbackForm {
            $form->forceFill(['title' => Str::limit($title, 200, ''), 'intro' => Str::limit(trim((string) ($input['intro'] ?? $form->intro)), 1000, ''), 'questions' => array_values($questions), 'version' => $form->version + 1, 'updated_by_user_id' => $by->id])->save();
            $this->snapshot($form);
            AuditLog::record(AuditEvent::FeedbackFormSaved, $by, null, ['formular' => $form->audienceLabel(), 'fassung' => $form->version]);

            return $form;
        });
    }

    /** Setzt das Formular auf den mitgelieferten Standard zurück (neue Fassung). */
    public function reset(FeedbackForm $form, User $by): FeedbackForm
    {
        $default = FeedbackDefaults::forms()[$form->key] ?? null;

        if ($default === null) {
            throw new DomainException('Für dieses Formular gibt es keinen Standard.');
        }

        return DB::transaction(function () use ($form, $default, $by): FeedbackForm {
            $form->forceFill(['title' => $default['title'], 'intro' => $default['intro'], 'questions' => $default['questions'], 'version' => $form->version + 1, 'updated_by_user_id' => $by->id])->save();
            $this->snapshot($form);
            AuditLog::record(AuditEvent::FeedbackFormSaved, $by, null, ['formular' => $form->audienceLabel(), 'fassung' => $form->version, 'zurueckgesetzt' => true]);

            return $form;
        });
    }

    /**
     * Neue Variante einer Gruppe: Kopie der Fragen und der Einleitung des Ausgangsformulars derselben Gruppe, eigene Fassung 1, aktiv.
     *
     * @throws DomainException
     */
    public function createVariant(FeedbackForm $source, string $title, User $by): FeedbackForm
    {
        $title = trim($title);

        if ($title === '') {
            throw new DomainException('Bitte geben Sie der Variante einen Namen, zum Beispiel „Kurzfassung“.');
        }

        return DB::transaction(function () use ($source, $title, $by): FeedbackForm {
            $form = FeedbackForm::query()->create([
                'key' => 'v-'.Str::lower(Str::random(12)),
                'audience' => $source->audience,
                'title' => Str::limit($title, 200, ''),
                'intro' => $source->intro,
                'questions' => array_values($source->questions),
                'version' => 1,
                'active' => true,
                'updated_by_user_id' => $by->id,
            ]);
            $this->snapshot($form);
            AuditLog::record(AuditEvent::FeedbackFormSaved, $by, null, ['formular' => $form->audienceLabel(), 'fassung' => 1, 'variante' => true]);

            return $form;
        });
    }

    /**
     * Variante ein- oder ausschalten. Eine Gruppe braucht immer ein aktives Formular.
     *
     * @throws DomainException
     */
    public function setActive(FeedbackForm $form, bool $active, User $by): FeedbackForm
    {
        if (! $active && FeedbackForm::query()->where('audience', $form->audience)->where('active', true)->whereKeyNot($form->id)->doesntExist()) {
            throw new DomainException('Mindestens ein Formular dieser Gruppe muss aktiv bleiben.');
        }

        $form->forceFill(['active' => $active, 'updated_by_user_id' => $by->id])->save();

        return $form;
    }

    /**
     * Importiert eine Variante aus einer Exportdatei (JSON). Die Gruppe kommt aus der Datei oder aus der Auswahl beim Import.
     * Jede Frage läuft durch dieselben Regeln wie beim Bearbeiten. Ist etwas ungültig, wird nichts gespeichert.
     *
     * @throws DomainException
     */
    public function importVariant(string $json, User $by, ?string $audience = null): FeedbackForm
    {
        $data = $this->decode($json);

        if (($data['format'] ?? null) !== FeedbackTransfer::FORMAT) {
            throw new DomainException('Die Datei ist keine Fragebogen-Datei aus dem Portal (erwartet: '.FeedbackTransfer::FORMAT.'). Für ganze Gruppen gibt es eine eigene Datei.');
        }

        $variant = $this->parseVariant($data, $audience);

        return DB::transaction(fn (): FeedbackForm => $this->createFromParsed($variant, $by, false));
    }

    /**
     * Importiert ein Gruppenpaket: alle Varianten einer Gruppe auf einmal. Alle oder keine.
     *
     * @return list<FeedbackForm>
     *
     * @throws DomainException
     */
    public function importBundle(string $json, User $by, ?string $audience = null): array
    {
        $data = $this->decode($json);

        if (($data['format'] ?? null) !== FeedbackTransfer::BUNDLE_FORMAT) {
            throw new DomainException('Die Datei ist kein Gruppenpaket aus dem Portal (erwartet: '.FeedbackTransfer::BUNDLE_FORMAT.').');
        }

        $variants = is_array($data['variants'] ?? null) ? $data['variants'] : [];

        if ($variants === []) {
            throw new DomainException('Das Gruppenpaket enthält keine Varianten.');
        }

        if (count($variants) > 20) {
            throw new DomainException('Ein Gruppenpaket darf höchstens 20 Varianten enthalten.');
        }

        $parsed = [];

        foreach ($variants as $number => $variant) {
            try {
                $parsed[] = $this->parseVariant(is_array($variant) ? $variant + ['audience' => $data['audience'] ?? null] : [], $audience);
            } catch (DomainException $exception) {
                throw new DomainException('Variante '.($number + 1).': '.$exception->getMessage());
            }
        }

        return DB::transaction(function () use ($parsed, $by): array {
            return array_map(fn (array $variant): FeedbackForm => $this->createFromParsed($variant, $by, true), $parsed);
        });
    }

    /** @return array<string, mixed> */
    private function decode(string $json): array
    {
        $data = json_decode($json, true);

        if (! is_array($data)) {
            throw new DomainException('Die Datei ist kein gültiges JSON.');
        }

        return $data;
    }

    /**
     * Prüft eine Variante aus einer Datei ohne zu speichern.
     *
     * @param  array<string, mixed>  $data
     * @return array{audience: string, title: string, intro: string, questions: list<array<string, mixed>>}
     *
     * @throws DomainException
     */
    private function parseVariant(array $data, ?string $audience): array
    {
        $audience = $audience !== null && $audience !== '' ? $audience : (string) ($data['audience'] ?? '');

        if (! array_key_exists($audience, FeedbackForm::AUDIENCES)) {
            throw new DomainException('Bitte wählen Sie eine Gruppe (SuS, LuL oder Teamende), weil die Datei keine gültige Gruppe nennt.');
        }

        $title = trim((string) ($data['title'] ?? ''));

        if ($title === '') {
            throw new DomainException('Die Datei hat keinen Titel.');
        }

        $rows = is_array($data['questions'] ?? null) ? $data['questions'] : [];

        if ($rows === []) {
            throw new DomainException('Die Datei enthält keine Fragen.');
        }

        if (count($rows) > self::MAX_QUESTIONS) {
            throw new DomainException('Ein Formular darf höchstens '.self::MAX_QUESTIONS.' Fragen haben.');
        }

        $questions = [];
        $ids = [];

        foreach ($rows as $number => $raw) {
            $where = 'Frage '.($number + 1);
            $type = (string) ($raw['type'] ?? '');

            // Ältere Typen (Ja/Nein, Namensfeld) kommen aus den Standardformularen und bleiben importierbar.
            if (! array_key_exists($type, FeedbackDefaults::TYPES)) {
                throw new DomainException("{$where}: Der Fragetyp „{$type}“ ist unbekannt.");
            }

            $id = (string) ($raw['id'] ?? '');

            if (! preg_match('/^[A-Za-z0-9_-]{1,20}$/', $id) || in_array($id, $ids, true)) {
                throw new DomainException("{$where}: Die Kennung „{$id}“ fehlt, ist ungültig oder doppelt.");
            }

            $ids[] = $id;

            try {
                $questions[] = $this->applyQuestion(['id' => $id, 'type' => $type, 'text' => '', 'hint' => '', 'required' => false], [
                    'text' => (string) ($raw['text'] ?? ''),
                    'hint' => (string) ($raw['hint'] ?? ''),
                    'required' => ! empty($raw['required']),
                    'options' => is_array($raw['options'] ?? null) ? $raw['options'] : [],
                    'display' => (string) ($raw['display'] ?? 'list'),
                    'steps' => (int) ($raw['steps'] ?? 5),
                    'labels' => is_array($raw['labels'] ?? null) ? implode("\n", $raw['labels']) : '',
                    'preselect' => ! empty($raw['preselect']),
                    'group' => (string) ($raw['group'] ?? ''),
                ]);
            } catch (DomainException $exception) {
                throw new DomainException("{$where}: ".$exception->getMessage());
            }
        }

        return [
            'audience' => $audience,
            'title' => $title,
            'intro' => Str::limit(trim((string) ($data['intro'] ?? '')), 1000, ''),
            'questions' => $questions,
        ];
    }

    /** @param  array{audience: string, title: string, intro: string, questions: list<array<string, mixed>>}  $variant */
    private function createFromParsed(array $variant, User $by, bool $bundle): FeedbackForm
    {
        $form = FeedbackForm::query()->create([
            'key' => 'v-'.Str::lower(Str::random(12)),
            'audience' => $variant['audience'],
            'title' => Str::limit($variant['title'], 200, ''),
            'intro' => $variant['intro'],
            'questions' => $variant['questions'],
            'version' => 1,
            'active' => true,
            'updated_by_user_id' => $by->id,
        ]);
        $this->snapshot($form);
        AuditLog::record(AuditEvent::FeedbackFormSaved, $by, null, ['formular' => $form->audienceLabel(), 'fassung' => 1, 'importiert' => true, 'paket' => $bundle]);

        return $form;
    }

    private function snapshot(FeedbackForm $form): void
    {
        FeedbackFormVersion::query()->updateOrCreate(['form_id' => $form->id, 'version' => $form->version], ['title' => $form->title, 'intro' => $form->intro, 'questions' => $form->questions, 'created_at' => now()]);
    }

    /**
     * Speichert eine einzelne Frage (Text, Hinweis, Platz, Pflicht, Antworten, Skalenbeschriftungen, Entfernen) als neue Fassung.
     *
     * @param  array<string, mixed>  $row
     *
     * @throws DomainException
     */
    public function saveQuestion(FeedbackForm $form, string $questionId, array $row, User $by): FeedbackForm
    {
        if (! collect($form->questions)->contains(fn (array $question): bool => $question['id'] === $questionId)) {
            throw new DomainException('Diese Frage gibt es in diesem Formular nicht mehr.');
        }

        return $this->save($form, [
            'title' => $form->title,
            'intro' => $form->intro,
            'q' => [$questionId => $row],
        ], $by, $questionId);
    }

    /**
     * Wendet die Angaben einer Frage an: Typ (nur angebotene Typen), Text, Hinweis, Pflicht und die typabhängigen Angaben.
     *
     * @param  array<string, mixed>  $question
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     *
     * @throws DomainException
     */
    private function applyQuestion(array $question, array $row): array
    {
        $type = (string) ($row['type'] ?? $question['type']);

        if ($type !== $question['type']) {
            if (! array_key_exists($type, FeedbackDefaults::OFFERED)) {
                throw new DomainException('Diesen Fragetyp gibt es nicht.');
            }

            $question['type'] = $type;
        }

        $text = trim((string) ($row['text'] ?? $question['text']));

        if ($text === '') {
            throw new DomainException('Eine Frage braucht einen Text. Entfernen Sie die Frage, wenn sie wegfallen soll.');
        }

        $question['text'] = Str::limit($text, 300, '');
        $question['hint'] = Str::limit(trim((string) ($row['hint'] ?? ($question['hint'] ?? ''))), 300, '');
        $question['required'] = ! empty($row['required']);

        // Gruppe: aufeinanderfolgende Fragen mit gleichem Namen erscheinen nacheinander auf einer Seite; leer = ohne Gruppe.
        if (array_key_exists('group', $row)) {
            $group = trim((string) $row['group']);
            $question['group'] = $group === '' ? null : Str::limit($group, 100, '');
        }

        if (in_array($question['type'], ['single', 'choice', 'multi'], true)) {
            // Antworten kommen als Liste (eine Zeile je Antwort) oder als Text mit einer Antwort pro Zeile.
            $raw = $row['options'] ?? (array) ($question['options'] ?? []);
            $question['options'] = $this->options(is_array($raw) ? implode("\n", $raw) : (string) $raw);
            $display = (string) ($row['display'] ?? ($question['display'] ?? 'list'));
            $question['display'] = array_key_exists($display, FeedbackDefaults::DISPLAYS) ? $display : 'list';
        }

        if ($question['type'] === 'scale') {
            $steps = (int) ($row['steps'] ?? ($question['steps'] ?? 5));

            if (! in_array($steps, FeedbackDefaults::SCALE_STEPS, true)) {
                throw new DomainException('Eine Skala hat 4, 5 oder 6 Stufen.');
            }

            $question['steps'] = $steps;
            $question['labels'] = $this->labels((string) ($row['labels'] ?? implode("\n", (array) ($question['labels'] ?? []))), $steps);
        }

        if ($question['type'] === 'emoji') {
            $question['preselect'] = ! empty($row['preselect']);
        }

        return $question;
    }

    /** Skalenbeschriftungen: keine, oder genau eine Zeile je Stufe. @return list<string> */
    private function labels(string $text, int $steps): array
    {
        $labels = array_values(array_filter(array_map(fn (string $line): string => Str::limit(trim($line), 100, ''), preg_split('/\R/', $text) ?: []), fn (string $line): bool => $line !== ''));

        if ($labels !== [] && count($labels) !== $steps) {
            throw new DomainException("Eine Skala mit {$steps} Stufen braucht {$steps} Beschriftungen, eine pro Zeile, oder gar keine.");
        }

        return $labels;
    }

    /** @return list<string> */
    private function options(string $text): array
    {
        $options = array_values(array_unique(array_filter(array_map(fn (string $line): string => Str::limit(trim($line), 100, ''), preg_split('/\R/', $text) ?: []), fn (string $line): bool => $line !== '')));

        if (count($options) < 2 || count($options) > 12) {
            throw new DomainException('Eine Auswahlfrage braucht zwischen 2 und 12 Antworten, eine pro Zeile.');
        }

        return $options;
    }

    /** @param  list<array<string, mixed>>  $questions */
    private function nextId(FeedbackForm $form, array $questions): string
    {
        $numbers = array_map(fn (array $question): int => (int) preg_replace('/\D/', '', (string) $question['id']), array_merge($form->questions, $questions));

        return 'q'.(max($numbers ?: [0]) + 1);
    }
}
