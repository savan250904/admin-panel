<?php

return [
    'brand' => [
        'name' => env('APP_NAME', 'RetailNexa'),
        'tagline' => 'POS, Inventory & Business Management System',
        'full_title' => env('APP_NAME', 'RetailNexa').' – POS, Inventory & Business Management System by WhiteSparkSoft',
        'vendor' => 'WhiteSparkSoft',
        'version' => '0.1.0-prototype',
        'stage' => 'clickable_prototype',
    ],

    'demo_mode' => (bool) env('APP_DEMO_MODE', false),

    'defaults' => [
        'currency_code' => 'INR',
        'currency_symbol' => '₹',
        'timezone' => 'Asia/Kolkata',
        'tax_mode' => 'exclusive',
        'allow_negative_stock' => false,
        'export_max_rows' => 10000,
    ],
];
