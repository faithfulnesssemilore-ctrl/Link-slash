<?php

return [
    'code_length' => 8,
    'code_attempts' => (int) env('SHORTENER_CODE_ATTEMPTS', 5),
    'cache_store' => env('SHORTENER_CACHE_STORE', 'redis'),
    'cache_ttl' => (int) env('SHORTENER_CACHE_TTL', 300),
    'negative_cache_ttl' => (int) env('SHORTENER_NEGATIVE_CACHE_TTL', 15),
    'disabled_cache_ttl' => (int) env('SHORTENER_DISABLED_CACHE_TTL', 60),
    'analytics_enabled' => (bool) env('SHORTENER_ANALYTICS_ENABLED', true),
    'analytics_queue' => env('SHORTENER_ANALYTICS_QUEUE', 'analytics'),
    'analytics_connection' => env('SHORTENER_ANALYTICS_CONNECTION', 'database'),
    'click_retention_days' => (int) env('SHORTENER_CLICK_RETENTION_DAYS', 30),
    'invalid_code_max_attempts' => (int) env('SHORTENER_INVALID_CODE_MAX_ATTEMPTS', 120),
    'invalid_code_decay_seconds' => (int) env('SHORTENER_INVALID_CODE_DECAY_SECONDS', 60),
    'link_management_per_minute' => (int) env('SHORTENER_LINK_MANAGEMENT_PER_MINUTE', 30),
    'public_create_per_minute' => (int) env('SHORTENER_PUBLIC_CREATE_PER_MINUTE', 10),
    'reject_private_destinations' => (bool) env('SHORTENER_REJECT_PRIVATE_DESTINATIONS', true),
];
