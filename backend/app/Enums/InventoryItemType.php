<?php

declare(strict_types=1);

namespace App\Enums;

enum InventoryItemType: string
{
    case Medication = 'medication';
    case MedicalSupply = 'medical_supply';
    case Consumable = 'consumable';
    case Equipment = 'equipment';
    case Other = 'other';
}
