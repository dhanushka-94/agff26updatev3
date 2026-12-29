<?php

namespace App\Support;

class Phone
{
    public static function normalize(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '+94') {
            return '';
        }
        $digits = preg_replace('/\D/', '', $value);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '94') && strlen($digits) > 2) {
            $digits = substr($digits, 2);
        }
        if (isset($digits[0]) && $digits[0] === '0') {
            $digits = substr($digits, 1);
        }
        if ($digits === '') {
            return '';
        }
        if (strlen($digits) > 9) {
            $digits = substr($digits, 0, 9);
        }
        return '+94'.$digits;
    }

    public static function isValid(?string $value): bool
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }
        return (bool) preg_match('/^\+94\d{9}$/', $value);
    }

    public static function message(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (!preg_match('/^\+94\d+$/', $value)) {
            return 'Use Sri Lanka format: +94 followed by 9 digits.';
        }
        $local = preg_replace('/^\+94/', '', $value);
        $len = strlen($local);
        if ($len !== 9) {
            return 'Enter exactly 9 digits after +94 ('.$len.'/9).';
        }
        return 'Enter a valid number: +94XXXXXXXXX.';
    }
}
