<?php

return [
    'email' => 'RotiKita@gmail.com',
    'whatsapp' => null,
    'address' => null,
    'opening_hours' => null,
    'instagram' => env('ROTIKITA_INSTAGRAM_URL'),
    'instagram_verified' => env('ROTIKITA_INSTAGRAM_VERIFIED', false),
    'tiktok' => env('ROTIKITA_TIKTOK_URL'),
    'tiktok_verified' => env('ROTIKITA_TIKTOK_VERIFIED', false),
    'demo_accounts' => [
        'instagram_url' => env('ROTIKITA_DEMO_INSTAGRAM_URL', 'https://www.instagram.com/rotikitaa1/'),
        'instagram_username' => env('ROTIKITA_DEMO_INSTAGRAM_USERNAME', '@Rotikitaa1'),
        'tiktok_url' => env('ROTIKITA_DEMO_TIKTOK_URL', 'https://www.tiktok.com/@rotikitaa1'),
        'tiktok_username' => env('ROTIKITA_DEMO_TIKTOK_USERNAME', '@Rotikitaa1'),
    ],
    'facebook' => env('ROTIKITA_FACEBOOK_URL'),
    'facebook_verified' => env('ROTIKITA_FACEBOOK_VERIFIED', false),
    'youtube' => env('ROTIKITA_YOUTUBE_URL'),
    'youtube_verified' => env('ROTIKITA_YOUTUBE_VERIFIED', false),
];
