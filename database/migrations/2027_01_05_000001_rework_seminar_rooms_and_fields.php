<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Seminare: Klassen- und Kostenstellenfelder entfallen. Räumlichkeiten werden in einer eigenen Tabelle gepflegt und
 * Terminen über room_id zugeordnet (das Freitextfeld location bleibt für Altdaten und freie Ortsangaben).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seminar_rooms', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 200);
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->string('street', 200)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('city', 100)->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('notes', 500)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['active', 'name']);
        });

        Schema::table('seminar_sessions', function (Blueprint $table): void {
            $table->foreignId('room_id')->nullable()->after('seminar_id')->constrained('seminar_rooms')->nullOnDelete();
        });

        Schema::table('seminars', function (Blueprint $table): void {
            $table->dropColumn(['classes_count', 'cost_center']);
        });
    }

    public function down(): void
    {
        Schema::table('seminars', function (Blueprint $table): void {
            $table->unsignedSmallInteger('classes_count')->nullable();
            $table->string('cost_center', 40)->nullable();
        });

        Schema::table('seminar_sessions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('room_id');
        });

        Schema::dropIfExists('seminar_rooms');
    }
};
