<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('content_items', function (Blueprint $table) {
            $table->foreignId('community_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->index(['community_id', 'module', 'status', 'published_at'], 'content_community_publication_index');
        });
    }

    public function down(): void
    {
        Schema::table('content_items', function (Blueprint $table) {
            $table->dropIndex('content_community_publication_index');
            $table->dropConstrainedForeignId('community_id');
        });
    }
};
