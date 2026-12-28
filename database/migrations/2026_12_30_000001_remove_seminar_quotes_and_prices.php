<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Angebote entfallen: Das Honorar wird direkt am Seminar als Betrag eingetragen. Kostenvoranschläge, Preislisten und Textbausteine werden entfernt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seminars', function (Blueprint $table): void {
            $table->unsignedInteger('honorarium_cents')->nullable()->after('team_needed');
            $table->unsignedInteger('leader_rate_cents')->nullable()->after('honorarium_cents');
        });

        // Verlaufszeilen der Angebote gibt es ohne die Angebote nicht mehr; sie würden sonst beim Anzeigen fehlschlagen.
        DB::table('seminar_events')->whereIn('type', ['quote_created', 'quote_updated'])->delete();

        Schema::dropIfExists('seminar_quote_versions');
        Schema::dropIfExists('seminar_quotes');
        Schema::dropIfExists('seminar_price_lists');
        Schema::dropIfExists('seminar_product_texts');
    }

    /** Die gelöschten Angebote lassen sich nicht wiederherstellen; zurück bleiben nur die Honorar-Spalten. */
    public function down(): void
    {
        Schema::table('seminars', function (Blueprint $table): void {
            $table->dropColumn(['honorarium_cents', 'leader_rate_cents']);
        });
    }
};
