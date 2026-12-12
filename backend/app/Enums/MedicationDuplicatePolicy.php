<?php

declare(strict_types=1);

namespace App\Enums;

enum MedicationDuplicatePolicy: string
{
    case Skip = 'skip';
    case Update = 'update';
    case Reject = 'reject';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
