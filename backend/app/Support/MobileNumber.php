<?php

namespace App\Support;

/** Indian mobile numbers: 10 digits, starting 6 to 9. */
final class MobileNumber
{
    public const PATTERN = '/^[6-9]\d{9}$/';

    /** Strips spacing and a +91 or 0 prefix. Anything else is left for validation to reject. */
    public static function normalize(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $digits = preg_replace('/[\s\-()]/', '', trim($value));

        return preg_replace('/^(?:\+91|91(?=\d{10}$)|0(?=\d{10}$))/', '', $digits);
    }
}
