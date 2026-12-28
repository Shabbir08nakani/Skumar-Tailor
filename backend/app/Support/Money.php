<?php

namespace App\Support;

/** Amounts are added up in paise, so decimals never drift. */
final class Money
{
    public static function paise(string|int|float|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    /** For printing, with Indian grouping: ₹1,23,456.00 */
    public static function rupees(int $paise): string
    {
        [$whole, $fraction] = explode('.', self::fromPaise(abs($paise)));
        $grouped = preg_replace('/\B(?=(\d{2})*\d{3}$)/', ',', $whole);

        return ($paise < 0 ? '-' : '')."₹$grouped.$fraction";
    }

    public static function fromPaise(int $paise): string
    {
        return number_format($paise / 100, 2, '.', '');
    }
}
