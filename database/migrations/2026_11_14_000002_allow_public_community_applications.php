<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            $table->dropForeign(['submitted_by']);
            $table->foreignId('submitted_by')->nullable()->change();
            $table->string('applicant_name', 160)->nullable();
            $table->string('applicant_email')->nullable();
            $table->string('applicant_phone', 20)->nullable();
        });

        Schema::table('communities', function (Blueprint $table) {
            $table->foreign('submitted_by')->references('id')->on('users')->nullOnDelete();
        });

        DB::table('communities')
            ->whereNotNull('submitted_by')
            ->orderBy('id')
            ->chunkById(100, function ($communities) {
                foreach ($communities as $community) {
                    $user = DB::table('users')->where('id', $community->submitted_by)->first();
                    if ($user) {
                        DB::table('communities')->where('id', $community->id)->update([
                            'applicant_name' => $user->name,
                            'applicant_email' => $user->email,
                            'applicant_phone' => $user->mobile,
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            $table->dropForeign(['submitted_by']);
            $table->dropColumn(['applicant_name', 'applicant_email', 'applicant_phone']);
            $table->foreignId('submitted_by')->nullable(false)->change();
        });

        Schema::table('communities', function (Blueprint $table) {
            $table->foreign('submitted_by')->references('id')->on('users')->restrictOnDelete();
        });
    }
};
