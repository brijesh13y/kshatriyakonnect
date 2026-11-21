<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('community_memberships', function (Blueprint $table): void {
            $table->string('payment_status', 24)->default('not_required')->after('status')->index();
        });
    }

    public function down(): void
    {
        Schema::table('community_memberships', function (Blueprint $table): void {
            $table->dropColumn('payment_status');
        });
    }
};
