<?php

$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
$host = preg_replace('/:\d+$/', '', $host) ?? $host;

$productionHosts = [
    'agristaff.olexto.com',
    'www.agristaff.olexto.com',
];

$cliProduction = PHP_SAPI === 'cli' && in_array('--env=production', $_SERVER['argv'] ?? [], true);

if (($cliProduction || in_array($host, $productionHosts, true)) && is_file(dirname(__DIR__).DIRECTORY_SEPARATOR.'.env.production')) {
    return '.env.production';
}

return '.env';
