<?php

declare(strict_types=1);

namespace App\Enums;

enum PermissionModule: string
{
    case Users = 'users';
    case Roles = 'roles';
    case Branches = 'branches';
    case Companies = 'companies';
    case Patients = 'patients';
    case Appointments = 'appointments';
    case Doctors = 'doctors';
    case Prescriptions = 'prescriptions';
    case Laboratory = 'laboratory';
    case Pharmacy = 'pharmacy';
    case Billing = 'billing';
    case Audit = 'audit';
    case Settings = 'settings';
}
