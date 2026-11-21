<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('communities')->update([
            'tenant_slug' => DB::raw('slug'),
        ]);
    }

    public function down(): void
    {
        // The previous tenant slugs were generated independently and cannot be
        // reconstructed reliably after they have been aligned with the public slug.
    }
};
