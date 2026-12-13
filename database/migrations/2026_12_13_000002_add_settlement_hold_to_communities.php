<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('communities', 'settlement_hold_business_days')) {
            Schema::table('communities', function (Blueprint $table): void {
                $table->unsignedTinyInteger('settlement_hold_business_days')->default(2)->after('payout_frequency');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('communities', 'settlement_hold_business_days')) {
            Schema::table('communities', function (Blueprint $table): void {
                $table->dropColumn('settlement_hold_business_days');
            });
        }
    }
};
