<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Startwerte für Web Controll: Die bisherigen Einträge aus config/portal.php (Systeme im Kopfbereich mit gesetzter
 * Adresse, Footer-Spalten) werden einmal übernommen. Danach pflegt die Administration die Inhalte in der Datenbank.
 * Die Konfiguration bleibt als Rückfallwert für Fehlerseiten erhalten.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $position = 0;
        foreach ((array) config('portal.systems', []) as $system) {
            if (empty($system['url']) || empty($system['label'])) {
                continue;
            }

            DB::table('web_header_links')->insert([
                'label' => (string) $system['label'],
                'url' => (string) $system['url'],
                'position' => ++$position,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $position = 0;
        foreach ((array) config('portal.footer', []) as $column) {
            foreach ((array) ($column['links'] ?? []) as $link) {
                DB::table('web_footer_links')->insert([
                    'heading' => (string) $column['heading'],
                    'label' => (string) $link['label'],
                    'url' => (string) $link['url'],
                    'position' => ++$position,
                    'active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('web_footer_links')->delete();
        DB::table('web_header_links')->delete();
    }
};
