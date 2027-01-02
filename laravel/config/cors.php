<?php

declare(strict_types=1);

// Only the standalone local frontend can call the development API from a browser.
return [
    'paths' => env('APP_ENV') === 'production' ? [] : ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'OPTIONS'],
    'allowed_origins' => ['http://127.0.0.1:3000'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
