<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seminars', function (Blueprint $table): void {
            $table->timestamp('published_at')->nullable()->after('team_needed');
        });

        // Bereits offene Ausschreibungen bleiben offen.
        DB::table('seminars')->where('status', 'scheduled')->where('team_needed', '>', 0)->update(['published_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('seminars', function (Blueprint $table): void {
            $table->dropColumn('published_at');
        });
    }
};
