<?php

$appUrl = (string) env('APP_URL', 'http://localhost');
$parts = parse_url($appUrl) ?: [];
$origin = isset($parts['scheme'], $parts['host'])
    ? $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '')
    : 'http://localhost';

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS', 'HEAD'],
    'allowed_origins' => array_values(array_unique(array_filter([
        $origin,
        'http://localhost',
        'http://127.0.0.1',
    ]))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Content-Type', 'Authorization', 'X-Api-Token', 'X-Requested-With', 'X-CSRF-Token'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
