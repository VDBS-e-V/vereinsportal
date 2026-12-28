<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table): void {
            $table->dropColumn(['contract_status', 'contract_signed_on', 'contract_valid_until', 'contract_note']);
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table): void {
            $table->string('contract_status', 16)->default('none')->after('status');
            $table->date('contract_signed_on')->nullable()->after('contract_status');
            $table->date('contract_valid_until')->nullable()->after('contract_signed_on');
            $table->text('contract_note')->nullable()->after('contract_valid_until');
        });
    }
};
