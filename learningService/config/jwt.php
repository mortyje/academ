<?php

return [
    'TTL' => env('JWT_TTL', 60 * 60 * 24 * 7),
    'secret' => env('JWT_SECRET', 'academy-platform-jwt-secret-2026-rotate-me'),
];

