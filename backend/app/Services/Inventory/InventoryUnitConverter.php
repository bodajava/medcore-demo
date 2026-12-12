<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Support\MoneyMath;

/**
 * Decimal-safe conversion between purchase and base units.
 *
 * Quantities are stored in the item's base unit; purchase quantities are
 * converted with the item's conversion factor (1 purchase unit = N base
 * units). No quantity may ever become negative.
 */
final class InventoryUnitConverter
{
    public static function toBase(string|int|float $purchaseQuantity, string|int|float $conversionFactor): string
    {
        return MoneyMath::mul($purchaseQuantity, $conversionFactor, 3);
    }

    public static function toPurchase(string|int|float $baseQuantity, string|int|float $conversionFactor): string
    {
        if (MoneyMath::isZero($conversionFactor)) {
            return (string) $baseQuantity;
        }

        return MoneyMath::div($baseQuantity, $conversionFactor, 3);
    }
}
