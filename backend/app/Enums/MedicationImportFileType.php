<?php

declare(strict_types=1);

namespace App\Enums;

enum MedicationImportFileType: string
{
    case Csv = 'csv';
    case Xlsx = 'xlsx';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
