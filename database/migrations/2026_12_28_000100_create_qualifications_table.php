<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Modul: Qualifications (VP-01 laut docs/VEREINSPORTAL_REQUIREMENTS.md, MethodenMatrix).
    public function up(): void
    {
        Schema::create('qualifications', function (Blueprint $table): void {
            $table->id();

            // Stabile, nach außen sichtbare Kennung (z. B. für den OIDC-Claim in VP-02) - bleibt bei Umbenennung gleich.
            $table->uuid('uuid')->unique();

            $table->string('name', 150)->unique();
            $table->text('description')->nullable();
            $table->boolean('active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qualifications');
    }
};
