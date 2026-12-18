<?php

// Default MVP: satu origin (Nginx menyajikan SPA dan meneruskan /api, /sanctum, /up).
// Bila frontend dipindah ke subdomain terpisah, isi paths/allowed_origins eksplisit
// dan supports_credentials=true sesuai TSD Bagian 6.
return [
    'paths' => [],
    'allowed_methods' => ['*'],
    'allowed_origins' => [],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
