<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('community_memberships', function (Blueprint $table) {
            $table->index(['user_id', 'status', 'community_id'], 'community_memberships_user_status_community_idx');
        });

        Schema::table('content_items', function (Blueprint $table) {
            $table->index(['status', 'module', 'published_at'], 'content_items_status_module_published_idx');
        });
    }

    public function down(): void
    {
        Schema::table('content_items', function (Blueprint $table) {
            $table->dropIndex('content_items_status_module_published_idx');
        });

        Schema::table('community_memberships', function (Blueprint $table) {
            $table->dropIndex('community_memberships_user_status_community_idx');
        });
    }
};
