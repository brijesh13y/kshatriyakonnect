<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    private const RESERVED_TENANT_SLUGS = [
        'about', 'admin', 'api', 'communities', 'contact', 'directory',
        'login', 'logout', 'matrimony', 'member', 'register', 'services',
        'up', 'verify',
    ];

    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table): void {
            $table->string('tenant_slug', 190)->nullable()->unique();
        });

        $usedSlugs = [];

        foreach (DB::table('communities')->orderBy('id')->get(['id', 'name']) as $community) {
            $baseSlug = Str::slug($community->name) ?: 'community-'.$community->id;
            if (in_array($baseSlug, self::RESERVED_TENANT_SLUGS, true)) {
                $baseSlug .= '-community';
            }
            $tenantSlug = $baseSlug;
            $suffix = 2;

            while (isset($usedSlugs[$tenantSlug])) {
                $tenantSlug = $baseSlug.'-'.$suffix++;
            }

            $usedSlugs[$tenantSlug] = true;

            DB::table('communities')
                ->where('id', $community->id)
                ->update(['tenant_slug' => $tenantSlug]);
        }
    }

    public function down(): void
    {
        Schema::table('communities', function (Blueprint $table): void {
            $table->dropUnique('communities_tenant_slug_unique');
            $table->dropColumn('tenant_slug');
        });
    }
};
