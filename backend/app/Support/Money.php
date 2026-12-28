<?php

namespace App\Support;

/** Amounts are added up in paise, so decimals never drift. */
final class Money
{
    public static function paise(string|int|float|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public static function fromPaise(int $paise): string
    {
        return number_format($paise / 100, 2, '.', '');
    }
}
