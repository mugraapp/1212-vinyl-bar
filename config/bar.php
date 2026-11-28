<?php

/*
 * Public details of the bar shown across the website.
 * Fill in the real values through .env when they are known.
 */
return [
    'name' => '1212 Vinyl Bar',
    'tagline' => 'Coffee. Vinyl. Clothes. Culture.',
    'hours' => 'Секој ден · 12:00 – 20:00',
    'opening_date' => env('BAR_OPENING_DATE', '2027-02-15'),
    'address' => env('BAR_ADDRESS', 'Скопје'),
    'map_url' => env('BAR_MAP_URL'),
    'phone' => env('BAR_PHONE'),
    'email' => env('BAR_EMAIL'),
    'instagram' => env('BAR_INSTAGRAM'),
    'youtube' => env('BAR_YOUTUBE'),
    'tiktok' => env('BAR_TIKTOK'),
];
