<?php

return [
    'public_local_domain' => env('PUBLIC_LOCAL_DOMAIN', 'localhost'),
    'base_domain' => env('BASE_DOMAIN', 'basecamp.test'),
    'reserved_subdomains' => ['admin', 'api', 'www', 'mail', 'static'],
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),
];
