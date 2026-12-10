<?php

namespace App\Support;

class Size
{
    // 40.5 -> [40, '1/2'], 40 -> [40, null], nothing -> ['', null]
    public static function split(float|int|string|null $value): array
    {
        if ($value === null || $value === '') {
            return ['', null];
        }

        $number = (float) $value;
        $whole = (int) floor($number + 0.0001);
        $rest = round($number - $whole, 3);

        foreach (config('garments.fractions') as $key => $decimal) {
            if (abs($decimal - $rest) < 0.001) {
                return [$whole, $key];
            }
        }

        return [$whole, null];
    }

    // 40 and '1/2' -> 40.5
    public static function combine(int|string|null $whole, ?string $fraction): ?float
    {
        if ($whole === null || $whole === '') {
            return null;
        }

        $extra = $fraction !== null ? (config('garments.fractions')[$fraction] ?? 0) : 0;

        return round((int) $whole + $extra, 2);
    }
}