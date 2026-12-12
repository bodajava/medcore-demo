<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Decimal-safe arithmetic helpers built on bcmath.
 *
 * All procurement and inventory money/quantity computations must go through
 * these helpers so no float drift can corrupt totals, costs or balances.
 */
final class MoneyMath
{
    public static function add(string|int|float $a, string|int|float $b, int $scale = 2): string
    {
        return bcadd((string) $a, (string) $b, $scale);
    }

    public static function sub(string|int|float $a, string|int|float $b, int $scale = 2): string
    {
        return bcsub((string) $a, (string) $b, $scale);
    }

    public static function mul(string|int|float $a, string|int|float $b, int $scale = 2): string
    {
        return bcmul((string) $a, (string) $b, $scale);
    }

    public static function div(string|int|float $a, string|int|float $b, int $scale = 2): string
    {
        return bcdiv((string) $a, (string) $b, $scale);
    }

    public static function compare(string|int|float $a, string|int|float $b): int
    {
        return bccomp((string) $a, (string) $b);
    }

    public static function isZero(string|int|float $a, int $scale = 3): bool
    {
        return bccomp((string) $a, '0', $scale) === 0;
    }

    public static function isNegative(string|int|float $a, int $scale = 3): bool
    {
        return bccomp((string) $a, '0', $scale) < 0;
    }

    public static function sum(array $values, int $scale = 2): string
    {
        $total = '0';

        foreach ($values as $value) {
            $total = self::add($total, $value, $scale);
        }

        return $total;
    }

    public static function max(string|int|float $a, string|int|float $b): string
    {
        return self::compare($a, $b) >= 0 ? (string) $a : (string) $b;
    }
}
