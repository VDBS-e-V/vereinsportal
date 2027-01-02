<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Räumlichkeiten liegen außerhalb von Schulen: Die Zuordnung zu einer Schule entfällt. Dafür kommen Kontakt, Webseite,
 * Beschreibung, Eigenschaften und Ausstattung hinzu. Die bisherigen Hinweise werden als Beschreibung übernommen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seminar_rooms', function (Blueprint $table): void {
            $table->string('contact_name', 150)->nullable()->after('city');
            $table->string('contact_email', 190)->nullable()->after('contact_name');
            $table->string('contact_phone', 60)->nullable()->after('contact_email');
            $table->string('website', 255)->nullable()->after('contact_phone');
            $table->text('description')->nullable()->after('website');
            $table->text('features')->nullable()->after('description');
            $table->text('equipment')->nullable()->after('features');
        });

        DB::table('seminar_rooms')->whereNotNull('notes')->update(['description' => DB::raw('notes')]);

        Schema::table('seminar_rooms', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('partner_id');
            $table->dropColumn('notes');
        });
    }

    public function down(): void
    {
        Schema::table('seminar_rooms', function (Blueprint $table): void {
            $table->foreignId('partner_id')->nullable()->after('name')->constrained('partners')->nullOnDelete();
            $table->string('notes', 500)->nullable()->after('capacity');
        });

        DB::table('seminar_rooms')->whereNotNull('description')->update(['notes' => DB::raw('substr(description, 1, 500)')]);

        Schema::table('seminar_rooms', function (Blueprint $table): void {
            $table->dropColumn(['contact_name', 'contact_email', 'contact_phone', 'website', 'description', 'features', 'equipment']);
        });
    }
};
