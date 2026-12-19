<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $services = [
            ['matrimony', 'Matrimony', 'Adult-only introductions with separate consent and privacy controls.', 'विवाह परिचय', 'सहमति और गोपनीयता के साथ वैवाहिक परिचय।'],
            ['education', 'Education', 'Scholarships, institutions, mentoring and student support.', 'शिक्षा', 'छात्रवृत्ति, संस्थान, मार्गदर्शन और छात्र सहायता।'],
            ['business', 'Business Network', 'Business listings, services, enquiries and referrals.', 'व्यापार नेटवर्क', 'व्यापार सूची, सेवाएँ, पूछताछ और संदर्भ।'],
            ['lawyer', 'Lawyer & CA', 'Discover independent professionals and consultation services.', 'वकील और सीए', 'स्वतंत्र पेशेवर और परामर्श सेवाएँ खोजें।'],
            ['legal', 'Legal help', 'Find independent legal professionals and community guidance.', 'कानूनी सहायता', 'कानूनी पेशेवर और सामुदायिक मार्गदर्शन पाएँ।'],
            ['schemes', 'Government Schemes', 'Central and state schemes with official source links.', 'सरकारी योजनाएँ', 'केंद्र और राज्य की योजनाएँ आधिकारिक स्रोतों के साथ।'],
            ['jobs', 'Jobs & Careers', 'Job listings, internships and career guidance.', 'नौकरी और करियर', 'नौकरी, इंटर्नशिप और करियर मार्गदर्शन।'],
            ['events', 'Events', 'Community meetings, conferences and registrations.', 'कार्यक्रम', 'सामुदायिक बैठकें, सम्मेलन और पंजीकरण।'],
            ['sports', 'Sports', 'Sports activities, competitions and community participation.', 'खेल', 'खेल गतिविधियाँ, प्रतियोगिताएँ और सामुदायिक भागीदारी।'],
            ['volunteer', 'Community service', 'Discover ways to volunteer and support community initiatives.', 'सामुदायिक सेवा', 'स्वयंसेवा और सामुदायिक पहलों में सहयोग के अवसर।'],
            ['gallery', 'Photo & Video Gallery', 'Approved albums and moderated community media.', 'फोटो और वीडियो गैलरी', 'स्वीकृत एल्बम और संयमित सामुदायिक मीडिया।'],
        ];

        foreach ($services as [$slug, $title, $description, $hindiTitle, $hindiDescription]) {
            if (DB::table('content_items')->where('slug', 'service-'.$slug)->exists()) continue;
            DB::table('content_items')->insert([
                'module' => 'services', 'title' => $title, 'slug' => 'service-'.$slug,
                'summary' => $description, 'body' => $description, 'status' => 'published', 'featured' => false,
                'translations' => json_encode(['hi' => ['title' => $hindiTitle, 'summary' => $hindiDescription, 'body' => $hindiDescription]], JSON_UNESCAPED_UNICODE),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('content_items')->where('module', 'services')->delete();
    }
};
