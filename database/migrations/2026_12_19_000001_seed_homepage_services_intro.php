<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::table('content_items')->where('slug', 'homepage-services-intro')->exists()) {
            return;
        }

        DB::table('content_items')->insert([
            'module' => 'pages',
            'title' => 'Everything you need to',
            'slug' => 'homepage-services-intro',
            'summary' => 'move forward.',
            'body' => 'One trusted place to build relationships, find support and create new opportunities.',
            'status' => 'published',
            'featured' => false,
            'translations' => json_encode([
                'hi' => [
                    'title' => 'आगे बढ़ने के लिए',
                    'summary' => 'आपको सब कुछ चाहिए।',
                    'body' => 'रिश्ते बनाने, सहायता पाने और नए अवसर बनाने का एक विश्वसनीय स्थान।',
                ],
            ], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('content_items')->where('slug', 'homepage-services-intro')->delete();
    }
};
