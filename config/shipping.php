<?php

return [
    'biteship' => [
        // Sandbox and production share the URL; the API key decides (biteship_test.… keys are sandbox).
        'url' => env('DK_SHIPPING_BITESHIP_URL', 'https://api.biteship.com'),
        'timeout' => 15,
    ],
    // How long a tracking answer is reused (seconds).
    'tracking_cache' => 1800,
];
