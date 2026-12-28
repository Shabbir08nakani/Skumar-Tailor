<?php

namespace App\Support;

/** Stock is added up in thousandths, so metres never drift. */
final class Quantity
{
    public static function units(string|int|float|null $quantity): int
    {
        return (int) round((float) $quantity * 1000);
    }

    public static function fromUnits(int $units): string
    {
        return number_format($units / 1000, 3, '.', '');
    }

    /** "12.500" reads as "12.5", "40.000" as "40". */
    public static function display(string|float $quantity): string
    {
        return (string) (float) $quantity;
    }
}
