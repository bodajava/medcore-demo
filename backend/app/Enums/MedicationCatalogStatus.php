<?php

declare(strict_types=1);

namespace App\Enums;

enum MedicationCatalogStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Discontinued = 'discontinued';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
