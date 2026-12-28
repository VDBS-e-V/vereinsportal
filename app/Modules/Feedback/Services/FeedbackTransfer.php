<?php

namespace App\Modules\Feedback\Services;

use App\Modules\Feedback\Models\FeedbackForm;

/**
 * Exportdatei einer Fragebogen-Variante (JSON): Gruppe, Titel, Einleitung und Fragen. Der Import prüft die Datei über FeedbackForms::importVariant.
 */
final class FeedbackTransfer
{
    public const FORMAT = 'vdbs-feedback-form';

    public const VERSION = 1;

    /** Gruppenpaket: alle Varianten einer Gruppe in einer Datei. */
    public const BUNDLE_FORMAT = 'vdbs-feedback-bundle';

    /** @return array<string, mixed> */
    public function export(FeedbackForm $form): array
    {
        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'exportiert_am' => now()->toIso8601String(),
            'audience' => $form->audience,
            'title' => $form->title,
            'intro' => $form->intro,
            'questions' => array_values(array_map(fn (array $question): array => array_filter([
                'id' => $question['id'],
                'type' => $question['type'],
                'text' => $question['text'],
                'hint' => $question['hint'] ?? null,
                'required' => (bool) ($question['required'] ?? false),
                'options' => $question['options'] ?? null,
                'display' => $question['display'] ?? null,
                'steps' => $question['steps'] ?? null,
                'labels' => $question['labels'] ?? null,
                'preselect' => isset($question['preselect']) ? (bool) $question['preselect'] : null,
                'group' => $question['group'] ?? null,
            ], fn ($value): bool => $value !== null), $form->questions)),
        ];
    }

    /**
     * Gruppenpaket: alle Varianten einer Gruppe in einer Datei (jede Variante im Format der Einzeldatei, ohne Wiederholung der Gruppe).
     *
     * @param  iterable<FeedbackForm>  $forms
     * @return array<string, mixed>
     */
    public function exportBundle(string $audience, iterable $forms): array
    {
        $variants = [];

        foreach ($forms as $form) {
            $single = $this->export($form);
            unset($single['format'], $single['version'], $single['audience'], $single['exportiert_am']);
            $variants[] = $single;
        }

        return [
            'format' => self::BUNDLE_FORMAT,
            'version' => self::VERSION,
            'exportiert_am' => now()->toIso8601String(),
            'audience' => $audience,
            'variants' => $variants,
        ];
    }
}
