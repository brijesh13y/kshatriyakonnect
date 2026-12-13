<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('community_certificate_templates', function (Blueprint $table): void {
            $table->text('motto_hi')->nullable()->after('motto');
            $table->text('subtitle_hi')->nullable()->after('subtitle');
            $table->text('footer_text_hi')->nullable()->after('footer_text');
            $table->string('issuer_name_hi', 180)->nullable()->after('issuer_name');
            $table->string('issuer_title_hi', 180)->nullable()->after('issuer_title');
        });

        if (!Schema::hasColumn('community_roles', 'name_hi')) {
            Schema::table('community_roles', function (Blueprint $table): void {
                $table->string('name_hi', 120)->nullable()->after('name');
            });
        }

        $roleTranslations = [
            'member' => 'सदस्य',
            'community_admin' => 'सामुदायिक प्रशासक',
            'national_president' => 'राष्ट्रीय अध्यक्ष',
            'state_president' => 'प्रदेश अध्यक्ष',
            'district_president' => 'जिला अध्यक्ष',
            'district_secretary' => 'जिला सचिव',
            'secretary' => 'सचिव',
            'treasurer' => 'कोषाध्यक्ष',
        ];
        foreach ($roleTranslations as $slug => $nameHi) {
            \DB::table('community_roles')->where('slug', $slug)->whereNull('name_hi')->update(['name_hi' => $nameHi]);
        }
    }

    public function down(): void
    {
        Schema::table('community_certificate_templates', function (Blueprint $table): void {
            $table->dropColumn(['motto_hi', 'subtitle_hi', 'footer_text_hi', 'issuer_name_hi', 'issuer_title_hi']);
        });

        if (Schema::hasColumn('community_roles', 'name_hi')) {
            Schema::table('community_roles', function (Blueprint $table): void {
                $table->dropColumn('name_hi');
            });
        }
    }
};
