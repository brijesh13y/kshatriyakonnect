<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityProfileSetting extends Model
{
    protected $fillable = [
        'community_id', 'hero_kicker', 'hero_heading', 'hero_body',
        'purpose_kicker', 'purpose_heading', 'purpose_body', 'purpose_enabled',
        'values_kicker', 'values_heading', 'values_body',
        'core_values', 'network_heading', 'network_body', 'network_actions',
        'network_kicker',
        'vision_heading', 'vision_body', 'vision_enabled',
        'mission_heading', 'mission_body', 'mission_enabled',
        'leadership_name', 'leadership_designation', 'leadership_title_en',
        'leadership_title_hi', 'leadership_contacts', 'leadership_enabled',
        'cta_heading', 'cta_description', 'cta_button_text', 'cta_url', 'cta_enabled', 'translations',
    ];

    protected function casts(): array
    {
        return [
            'vision_enabled' => 'boolean',
            'mission_enabled' => 'boolean',
            'purpose_enabled' => 'boolean',
            'values_kicker' => 'string',
            'values_heading' => 'string',
            'core_values' => 'array',
            'network_actions' => 'array',
            'leadership_contacts' => 'array',
            'leadership_enabled' => 'boolean',
            'cta_enabled' => 'boolean',
            'translations' => 'array',
        ];
    }

    public function translated(string $field, string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        return data_get($this->translations, $locale.'.'.$field) ?: $this->{$field};
    }

    public function __get($key)
    {
        if ($key === 'leadership_title_hi') {
            return parent::__get($key);
        }

        if (str_ends_with($key, '_hi')) {
            return data_get($this->translations, 'hi.'.substr($key, 0, -3));
        }

        return parent::__get($key);
    }

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    public static function defaults(): array
    {
        return [
            'hero_kicker' => 'Community profile',
            'hero_kicker_hi' => null,
            'hero_heading' => null,
            'hero_heading_hi' => null,
            'hero_body' => null,
            'hero_body_hi' => null,
            'purpose_kicker' => 'Our purpose',
            'purpose_kicker_hi' => null,
            'purpose_heading' => 'Connecting our community. Empowering our people.',
            'purpose_heading_hi' => null,
            'purpose_body' => 'We bring people closer through participation, shared resources, supportive initiatives, skill development and opportunities that help the whole community move forward together.',
            'purpose_body_hi' => null,
            'purpose_enabled' => true,
            'values_kicker' => 'Our core values',
            'values_heading' => 'What we stand for.',
            'values_body' => 'Guiding principles that shape this community’s initiatives and define who we are.',
            'core_values' => [
                ['title' => 'Community unity', 'body' => 'Bringing people together across regions and generations.'],
                ['title' => 'Education and growth', 'body' => 'Promoting learning, skills and opportunity for every member.'],
                ['title' => 'Social welfare', 'body' => 'Supporting the wellbeing and development of our community.'],
                ['title' => 'Cultural preservation', 'body' => 'Honouring our history, traditions and shared values.'],
                ['title' => 'Opportunities', 'body' => 'Creating pathways for professional and entrepreneurial progress.'],
                ['title' => 'Collective strength', 'body' => 'Working together for a stronger, self-reliant community.'],
            ],
            'network_heading' => 'One network. Many hands.',
            'network_body' => null,
            'network_actions' => [
                ['title' => 'Connect with members', 'body' => 'Meet and support people in your community.', 'url' => null],
                ['title' => 'Build local networks', 'body' => 'Strengthen community relationships across regions.', 'url' => null],
                ['title' => 'Collaborate on initiatives', 'body' => 'Turn shared ideas into meaningful action.', 'url' => null],
                ['title' => 'Participate in events', 'body' => 'Stay involved in gatherings and community activities.', 'url' => null],
            ],
            'network_kicker' => 'Our people, our strength',
            'vision_heading' => 'Our Vision',
            'vision_heading_hi' => null,
            'vision_body' => 'To build a united, empowered, educated and progressive Kshatriya community that contributes meaningfully to the development of our nation.',
            'vision_body_hi' => null,
            'vision_enabled' => true,
            'mission_heading' => 'Our Mission',
            'mission_heading_hi' => null,
            'mission_body' => '<ul><li>Protect community interests and welfare.</li><li>Strengthen unity and coordination across India.</li><li>Encourage education, employment, entrepreneurship and youth development.</li><li>Build national, state, district and Panchayat networks.</li><li>Preserve cultural heritage and promote social harmony.</li></ul>',
            'mission_body_hi' => null,
            'mission_enabled' => true,
            'leadership_name' => 'Kunwar Devendra Singh Rana',
            'leadership_designation' => 'Advocate',
            'leadership_title_en' => 'Founder & National President',
            'leadership_title_hi' => 'संस्थापक एवं राष्ट्रीय अध्यक्ष',
            'leadership_contacts' => ['+91 98060 60940', '+91 78006 56930'],
            'leadership_enabled' => true,
            'cta_heading' => 'Join hands with us',
            'cta_heading_hi' => null,
            'cta_description' => 'Contribute to a stronger, united community.',
            'cta_description_hi' => null,
            'cta_button_text' => 'Become a Member ↗',
            'cta_button_text_hi' => null,
            'cta_url' => null,
            'cta_enabled' => true,
        ];
    }
}
