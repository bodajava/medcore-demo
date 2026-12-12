<?php

declare(strict_types=1);

namespace App\Support;

final class SensitiveData
{
    /**
     * Mask an identifier so only the last four characters remain visible.
     * Returns null for null/empty input. Never logs or exposes full values.
     */
    public static function maskIdentifier(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (mb_strlen($value) <= 4) {
            return '****';
        }

        return str_repeat('*', mb_strlen($value) - 4).mb_substr($value, -4);
    }
}
