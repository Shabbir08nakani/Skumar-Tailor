<?php

namespace App\Support;

/**
 * A contact number that can be a mobile or a landline.
 * Mobiles are 10 digits. Landlines are stored as 0, STD code and number: 11 digits.
 */
final class PhoneNumber
{
    public const PATTERN = '/^(?:[6-9]\d{9}|0[1-9]\d{9})$/';

    public static function normalize(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $digits = preg_replace('/[\s\-().]/', '', trim($value));
        $digits = preg_replace('/^(?:\+91|91(?=\d{10}$))/', '', $digits);

        // A landline typed without its leading 0.
        return preg_match('/^[1-5]\d{9}$/', $digits) ? "0$digits" : $digits;
    }
}
