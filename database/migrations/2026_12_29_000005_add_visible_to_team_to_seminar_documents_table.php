<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seminar_documents', function (Blueprint $table): void {
            $table->boolean('visible_to_team')->default(false)->after('is_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('seminar_documents', function (Blueprint $table): void {
            $table->dropColumn('visible_to_team');
        });
    }
};
