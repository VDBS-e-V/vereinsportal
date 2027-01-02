<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Web Controll (Bereich Admins): externe Anbindungen, Footer-Links, Sperren von Bereichen, Seiten und Rollen sowie Einstellungen
 * (die Menüs selbst kommen mit 2026_12_31_000003)
 * (Wartungsmodus, Schlüssel-Wert-Paare). Die Inhalte werden in der Datenbank gepflegt; die Startwerte kommen aus der
 * Migration 2026_12_31_000002 bzw. aus config/portal.php (Rückfallwerte für Fehlerseiten ohne Datenbankzugriff).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_settings', function (Blueprint $table): void {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('web_header_links', function (Blueprint $table): void {
            $table->id();
            $table->string('label', 120);
            $table->string('url', 500);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('web_footer_links', function (Blueprint $table): void {
            $table->id();
            $table->string('heading', 120);
            $table->string('label', 120);
            $table->string('url', 500);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // Sperren: kind = area (Bereichswert), page (Routenmuster der Seite aus dem Katalog) oder role (Rollenschlüssel)
        Schema::create('web_locks', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 20);
            $table->string('key', 190);
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['kind', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_locks');
        Schema::dropIfExists('web_footer_links');
        Schema::dropIfExists('web_header_links');
        Schema::dropIfExists('web_settings');
    }
};
