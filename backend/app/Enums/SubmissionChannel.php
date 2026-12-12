<?php

declare(strict_types=1);

namespace App\Enums;

enum SubmissionChannel: string
{
    case Manual = 'manual';
    case Email = 'email';
    case Portal = 'portal';
    case Api = 'api';
}
