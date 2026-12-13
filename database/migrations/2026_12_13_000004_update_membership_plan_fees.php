<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('community_membership_plans')) {
            return;
        }

        $now = now();
        foreach (DB::table('communities')->pluck('id') as $communityId) {
            DB::table('community_membership_plans')->updateOrInsert(
                ['community_id' => $communityId, 'slug' => 'annual'],
                [
                    'name' => 'Annual Membership',
                    'name_hi' => 'वार्षिक सदस्यता',
                    'amount' => 501,
                    'currency' => 'INR',
                    'is_active' => true,
                    'sort_order' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('community_membership_plans')
                ->where('community_id', $communityId)
                ->where('slug', 'general')
                ->where('amount', 100)
                ->update(['amount' => 201, 'updated_at' => $now]);

            DB::table('community_membership_plans')
                ->where('community_id', $communityId)
                ->where('slug', 'lifetime')
                ->update(['amount' => DB::raw("CASE WHEN amount = 1000 THEN 1100 ELSE amount END"), 'sort_order' => 3, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('community_membership_plans')) {
            return;
        }

        DB::table('community_membership_plans')->where('slug', 'annual')->delete();
        DB::table('community_membership_plans')->where('slug', 'general')->where('amount', 201)->update(['amount' => 100]);
        DB::table('community_membership_plans')->where('slug', 'lifetime')->where('amount', 1100)->update(['amount' => 1000]);
    }
};
