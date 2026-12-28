<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fragetypen neu: Freitext wird zur Langantwort, Auswahl und Mehrfachauswahl zeigen als Liste, Skalen haben fünf Stufen.
 * Die Antworten bleiben im gleichen Format. Gilt für die Formulare und ihre Fassungen (Links verwenden die Fassung).
 */
return new class extends Migration
{
    private const MAP = ['text' => 'long', 'choice' => 'single'];

    public function up(): void
    {
        foreach (['feedback_forms', 'feedback_form_versions'] as $table) {
            foreach (DB::table($table)->select(['id', 'questions'])->get() as $row) {
                $questions = json_decode((string) $row->questions, true);

                if (! is_array($questions)) {
                    continue;
                }

                $changed = false;

                foreach ($questions as $i => $question) {
                    $type = $question['type'] ?? null;

                    if (isset(self::MAP[$type])) {
                        $questions[$i]['type'] = self::MAP[$type];
                        $changed = true;
                    }

                    if (in_array($questions[$i]['type'] ?? null, ['single', 'multi'], true) && ! isset($questions[$i]['display'])) {
                        $questions[$i]['display'] = 'list';
                        $changed = true;
                    }

                    if (($questions[$i]['type'] ?? null) === 'scale' && ! isset($questions[$i]['steps'])) {
                        $questions[$i]['steps'] = 5;
                        $changed = true;
                    }
                }

                if ($changed) {
                    DB::table($table)->where('id', $row->id)->update(['questions' => json_encode($questions, JSON_UNESCAPED_UNICODE)]);
                }
            }
        }
    }

    public function down(): void
    {
        // Die Umstellung ist nicht rückgängig zu machen (Langantwort und Freitext sind nicht mehr zu unterscheiden).
    }
};
