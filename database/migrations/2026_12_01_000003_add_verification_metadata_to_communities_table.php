<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table): void {
            $table->boolean('verification_confirmed')->default(false)->after('review_note');
            $table->timestamp('verification_confirmed_at')->nullable()->after('verification_confirmed');
            $table->foreignId('verification_confirmed_by')->nullable()->after('verification_confirmed_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('communities', function (Blueprint $table): void {
            $table->dropForeign(['verification_confirmed_by']);
            $table->dropColumn(['verification_confirmed', 'verification_confirmed_at', 'verification_confirmed_by']);
        });
    }
};
