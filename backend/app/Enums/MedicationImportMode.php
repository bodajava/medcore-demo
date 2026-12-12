<?php

declare(strict_types=1);

namespace App\Enums;

enum MedicationImportMode: string
{
    case Insert = 'insert';
    case Update = 'update';
    case Upsert = 'upsert';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
