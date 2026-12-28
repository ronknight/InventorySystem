<?php

namespace App\Libraries;

/**
 * Money amounts, exact to the cent.
 *
 * 10% of 147.15 is 14.715, which rounds to 14.72. As floats it comes out just below
 * 14.715, and whether round() makes up for that depends on the PHP version (8.2 does,
 * 8.4 doesn't). So the multiplying and rounding here is done in whole numbers. Halves
 * round away from zero, as in the .NET API's OrderCalculator.
 */
class Money
{
    /** Prices and percentages may have up to four decimals. */
    private const SCALE = 10000;

    /**
     * Price times quantity.
     */
    public static function line($price, int $qty): float
    {
        return self::divide(self::scaled($price, self::SCALE) * $qty, self::SCALE / 100) / 100;
    }

    /**
     * $percent % of $amount.
     */
    public static function percent($amount, $percent): float
    {
        return self::divide(self::scaled($amount, 100) * self::scaled($percent, self::SCALE), self::SCALE * 100) / 100;
    }

    /** A whole number, unless it is too big for one. */
    private static function scaled($number, int $scale): float|int
    {
        $scaled = round((float) $number * $scale);

        return abs($scaled) < PHP_INT_MAX ? (int) $scaled : $scaled;
    }

    /**
     * $number / $by as a whole number, halves away from zero.
     *
     * @param float|int $number a float when it is past PHP_INT_MAX; cents no longer matter then
     */
    private static function divide($number, int $by): float|int
    {
        if (is_float($number)) {
            return round($number / $by);
        }

        $half = intdiv($by, 2);

        // Remainder first, so adding the half can't overflow.
        return intdiv($number, $by) + intdiv($number % $by + ($number < 0 ? -$half : $half), $by);
    }
}
