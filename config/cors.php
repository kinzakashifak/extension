<?php

return [
    // Chrome extension calls: https://your-panel.com/api/login (Bearer token auth; no cookies required).
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // Chrome extensions send Origin: chrome-extension://<id>; wildcard allows these preflight requests.
    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];

