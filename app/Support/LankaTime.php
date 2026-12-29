<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

class LankaTime
{
    public const TIMEZONE = 'Asia/Colombo';

    public static function parse(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->timezone(self::TIMEZONE);
        }

        try {
            return Carbon::parse((string) $value, self::TIMEZONE)->timezone(self::TIMEZONE);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function dateTime(mixed $value, string $empty = '—'): string
    {
        $date = self::parse($value);

        return $date ? $date->format('d/m/Y, g:i A') : $empty;
    }

    public static function date(mixed $value, string $empty = '—'): string
    {
        $date = self::parse($value);

        return $date ? $date->format('d/m/Y') : $empty;
    }

    public static function api(mixed $value = null): string
    {
        $date = $value === null ? now(self::TIMEZONE) : self::parse($value);

        return $date ? $date->timezone(self::TIMEZONE)->format('Y-m-d H:i:s') : '';
    }
}
