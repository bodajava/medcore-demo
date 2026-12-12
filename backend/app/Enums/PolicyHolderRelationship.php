<?php

declare(strict_types=1);

namespace App\Enums;

enum PolicyHolderRelationship: string
{
    case Self = 'self';
    case Spouse = 'spouse';
    case Parent = 'parent';
    case Child = 'child';
    case Other = 'other';
}
