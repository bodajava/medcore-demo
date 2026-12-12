<?php

declare(strict_types=1);

namespace App\Enums;

enum MedicationSectorType: string
{
    case Pharmacy = 'pharmacy';
    case Clinic = 'clinic';
    case Hospital = 'hospital';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
