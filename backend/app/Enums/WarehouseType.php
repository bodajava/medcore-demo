<?php

declare(strict_types=1);

namespace App\Enums;

enum WarehouseType: string
{
    case Main = 'main';
    case Pharmacy = 'pharmacy';
    case Clinic = 'clinic';
    case Ward = 'ward';
    case Laboratory = 'laboratory';
    case Quarantine = 'quarantine';
    case Returns = 'returns';
}
