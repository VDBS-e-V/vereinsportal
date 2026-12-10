<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oauth_client_settings', function (Blueprint $table): void {
            $table->string('frontchannel_logout_uri')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('oauth_client_settings', function (Blueprint $table): void {
            $table->dropColumn('frontchannel_logout_uri');
        });
    }
};
