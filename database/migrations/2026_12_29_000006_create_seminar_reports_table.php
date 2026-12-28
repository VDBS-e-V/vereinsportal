<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seminar_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seminar_id')->unique()->constrained('seminars')->cascadeOnDelete();
            $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('course')->nullable();
            $table->unsignedInteger('participants_actual')->nullable();
            $table->text('incidents')->nullable();
            $table->text('recommendations')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seminar_reports');
    }
};
