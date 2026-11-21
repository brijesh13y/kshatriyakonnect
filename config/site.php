<?php

return [
    'membership_fees' => [
        'general' => (int) env('COMMUNITY_FEE_GENERAL', 100),
        'lifetime' => (int) env('COMMUNITY_FEE_LIFETIME', 1000),
        'patron' => (int) env('COMMUNITY_FEE_PATRON', 2500),
    ],
    'social' => [
        'facebook' => env('SOCIAL_FACEBOOK_URL'),
        'instagram' => env('SOCIAL_INSTAGRAM_URL'),
        'youtube' => env('SOCIAL_YOUTUBE_URL'),
        'linkedin' => env('SOCIAL_LINKEDIN_URL'),
    ],
];
