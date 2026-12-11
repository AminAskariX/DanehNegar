<?php
declare(strict_types=1);
namespace DanehNegar\Domain;

use InvalidArgumentException;

/** Base units: milligrams and integer rials. No floating-point money arithmetic. */
final class InventoryMath
{
    public const MAX = 9007199254740991;

    public static function checked(int $value): int
    {
        if ($value < 0 || $value > self::MAX) {
            throw new InvalidArgumentException('Value outside interoperable integer range');
        }
        return $value;
    }

    public static function add(int $a, int $b): int
    {
        return self::checked(self::checked($a) + self::checked($b));
    }

    public static function allocate(int $cost, int $part, int $whole): int
    {
        self::checked($cost); self::checked($part); self::checked($whole);
        if ($whole === 0 || $part === 0 || $part > $whole) {
            throw new InvalidArgumentException('Invalid stock quantity');
        }
        // Binary long multiplication/division: never form cost * part.
        $q = 0; $r = 0;
        foreach (str_split(decbin($part)) as $bit) {
            $q *= 2; $r *= 2;
            if ($bit === '1') {
                $q += intdiv($cost, $whole);
                $r += $cost % $whole;
            }
            $q += intdiv($r, $whole);
            $r %= $whole;
        }
        return self::checked($q + ($r * 2 >= $whole ? 1 : 0));
    }

    /** Exact migration from v0.1 base units; reject overflow, never round. */
    public static function fromGrams(int $grams): int
    {
        if (self::checked($grams) > intdiv(self::MAX, 1000)) {
            throw new InvalidArgumentException('Weight migration overflow');
        }
        return $grams * 1000;
    }

    public static function fromToman(int $toman): int
    {
        if (self::checked($toman) > intdiv(self::MAX, 10)) {
            throw new InvalidArgumentException('Money migration overflow');
        }
        return $toman * 10;
    }
}
