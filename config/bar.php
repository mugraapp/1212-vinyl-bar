<?php

/*
 * Public details of the bar shown across the website.
 * Fill in the real values through .env when they are known.
 */
return [
    'name' => '1212 Vinyl Bar',
    'tagline' => 'Vinyl. Coffee. Clothes. Culture.',
    'hours' => 'Секој ден · 12:00 – 20:00',
    // Show only the "coming soon" page to visitors until opening.
    'coming_soon' => (bool) env('BAR_COMING_SOON', true),
    'opening_date' => env('BAR_OPENING_DATE', '2027-02-15'),
    'address' => env('BAR_ADDRESS', 'Скопје'),
    'map_url' => env('BAR_MAP_URL'),
    'phone' => env('BAR_PHONE'),
    'email' => env('BAR_EMAIL'),
    'instagram' => env('BAR_INSTAGRAM'),
    'youtube' => env('BAR_YOUTUBE'),
    'tiktok' => env('BAR_TIKTOK'),

    // Seller details printed on outgoing invoices.
    'company' => [
        'name' => env('BAR_COMPANY_NAME', '1212 Vinyl Bar'),
        'address' => env('BAR_COMPANY_ADDRESS'),
        'tax_number' => env('BAR_COMPANY_TAX_NUMBER'),
        'registration_number' => env('BAR_COMPANY_REG_NUMBER'),
        'bank' => env('BAR_COMPANY_BANK'),
        'bank_account' => env('BAR_COMPANY_BANK_ACCOUNT'),
        'vat_payer' => (bool) env('BAR_COMPANY_VAT_PAYER', true),
    ],
];
