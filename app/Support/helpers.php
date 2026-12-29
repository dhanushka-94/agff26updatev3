<?php

use App\Support\LankaTime;

if (!function_exists('lk_datetime')) {
    function lk_datetime(mixed $value, string $empty = '—'): string
    {
        return LankaTime::dateTime($value, $empty);
    }
}

if (!function_exists('lk_date')) {
    function lk_date(mixed $value, string $empty = '—'): string
    {
        return LankaTime::date($value, $empty);
    }
}
