<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Koordination als Team: Eine Schule gehört genau zu einer Koordination, eine Koordination betreut mehrere Schulen.
 * Die Mitglieder sind Konten mit der Rolle Koordination.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coordinations', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->timestamps();
        });

        Schema::create('coordination_user', function (Blueprint $table): void {
            $table->foreignId('coordination_id')->constrained('coordinations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['coordination_id', 'user_id']);
        });

        Schema::table('partners', function (Blueprint $table): void {
            $table->foreignId('coordination_id')->nullable()->after('type')->constrained('coordinations')->nullOnDelete();
        });

        Schema::table('seminars', function (Blueprint $table): void {
            $table->foreignId('coordination_id')->nullable()->after('partner_id')->constrained('coordinations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('seminars', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('coordination_id');
        });

        Schema::table('partners', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('coordination_id');
        });

        Schema::dropIfExists('coordination_user');
        Schema::dropIfExists('coordinations');
    }
};
