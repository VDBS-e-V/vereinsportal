<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Modul: Qualifications (VP-01 laut docs/VEREINSPORTAL_REQUIREMENTS.md, MethodenMatrix).
    public function up(): void
    {
        Schema::create('qualification_assignments', function (Blueprint $table): void {
            $table->id();

            $table
                ->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table
                ->foreignId('qualification_id')
                ->constrained('qualifications')
                ->restrictOnDelete();

            $table->timestamp('granted_at');

            $table
                ->foreignId('granted_by_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // Eine Zuordnung endet durch ein Entzugsdatum, sie wird nie gelöscht (Nachvollziehbarkeit, wie bei role_assignments).
            $table->timestamp('revoked_at')->nullable();

            $table
                ->foreignId('revoked_by_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index(['user_id', 'qualification_id', 'revoked_at'], 'qualification_assignments_user_qual_revoked_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qualification_assignments');
    }
};
