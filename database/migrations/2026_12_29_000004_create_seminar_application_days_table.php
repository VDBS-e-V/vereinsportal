<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seminar_application_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seminar_application_id')->constrained('seminar_applications')->cascadeOnDelete();
            $table->foreignId('seminar_session_id')->constrained('seminar_sessions')->cascadeOnDelete();
            $table->boolean('available')->default(true);
            $table->timestamps();

            $table->unique(['seminar_application_id', 'seminar_session_id'], 'seminar_application_days_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seminar_application_days');
    }
};
