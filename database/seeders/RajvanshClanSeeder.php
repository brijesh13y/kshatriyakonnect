<?php

namespace Database\Seeders;

use App\Models\RajvanshClan;
use Illuminate\Database\Seeder;

class RajvanshClanSeeder extends Seeder
{
    public function run(): void
    {
        $lineages = [
            'suryavanshi' => ['Suryavanshi', 'सूर्यवंशी', [
                ['Gahlot / Gehlot', 'गहलोत'],
                ['Sisodia', 'सिसोदिया'],
                ['Rathore', 'राठौड़'],
                ['Kachwaha', 'कछवाहा'],
                ['Shekhawat', 'शेखावत'],
                ['Naruka', 'नरूका'],
                ['Bais', 'बैस'],
                ['Gaur', 'गौड़'],
                ['Bundela', 'बुंदेला', true],
                ['Gohil / Guhilot', 'गोहिल / गुहिलोट'],
                ['Jamwal', 'जामवाल', true],
                ['Rajawat', 'रजावत', true],
            ]],
            'chandravanshi' => ['Chandravanshi', 'चंद्रवंशी', [
                ['Bhati / Bhatti', 'भाटी / भट्टी'],
                ['Jadeja', 'जाडेजा'],
                ['Jadon / Jadaun', 'जादौन'],
                ['Tomar / Tanwar', 'तोमर / तंवर'],
                ['Chandel / Chandela', 'चंदेल / चंदेला'],
                ['Katoch', 'कटोच'],
                ['Pathania', 'पठानिया', true],
                ['Minhas', 'मिन्हास', true],
                ['Jasrotia', 'जसरोतिया', true],
                ['Jaswal', 'जसवाल', true],
                ['Chib', 'चिब', true],
                ['Kahluria', 'कहलूरिया', true],
                ['Sarvaiya', 'सरवैया', true],
                ['Chudasama', 'चुड़ासमा'],
            ]],
            'agnivanshi' => ['Agnivanshi', 'अग्निवंशी', [
                ['Chauhan', 'चौहान'],
                ['Hada', 'हाड़ा'],
                ['Deora', 'देवड़ा'],
                ['Khichi', 'खींची'],
                ['Bhadauria', 'भदौरिया'],
                ['Solanki / Chaulukya', 'सोलंकी / चालुक्य'],
                ['Parmar / Panwar', 'परमार / पंवार'],
                ['Parihar / Pratihar', 'परिहार / प्रतिहार'],
                ['Vaghela', 'वाघेला'],
                ['Ujjainiya', 'उज्जैनिया'],
                ['Sodha', 'सोढ़ा', true],
                ['Mori', 'मोरी', true],
            ]],
            'other' => ['Other – Family-level verification', 'अन्य – परिवार स्तर पर सत्यापन', [
                ['Jhala', 'झाला'],
                ['Chavda / Chawda', 'चावड़ा'],
                ['Makwana', 'मकवाना'],
                ['Dodia', 'डोडिया'],
                ['Sengar', 'सेंगर'],
                ['Nikumbh', 'निकुंभ'],
                ['Khangar', 'खंगार'],
                ['Rath', 'राठ'],
                ['Mohil', 'मोहिल'],
                ['Songara', 'सोनगरा'],
            ]],
        ];

        $sortOrder = 0;
        foreach ($lineages as $code => [$name, $nameHindi, $clans]) {
            if (RajvanshClan::where('rajvansh', $code)->exists()) {
                continue;
            }

            foreach ($clans as $clan) {
                [$clanEnglish, $clanHindi] = $clan;
                RajvanshClan::create([
                    'rajvansh' => $code,
                    'rajvansh_name' => $name,
                    'rajvansh_name_hi' => $nameHindi,
                    'clan_english' => $clanEnglish,
                    'clan_hindi' => $clanHindi,
                    'requires_family_verification' => $clan[2] ?? $code === 'other',
                    'sort_order' => ++$sortOrder,
                ]);
            }
        }
    }
}
