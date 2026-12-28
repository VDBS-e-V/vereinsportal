<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Gemeinsame E-Mail-Adresse der Koordination (Postfach des Teams); die Geschäftsstelle pflegt sie. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coordinations', function (Blueprint $table): void {
            $table->string('email', 190)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('coordinations', function (Blueprint $table): void {
            $table->dropColumn('email');
        });
    }
};
