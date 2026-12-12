<?php

declare(strict_types=1);

namespace App\Enums;

enum EncounterStatus: string
{
    case Draft = 'draft';
    case InProgress = 'in_progress';
    case Signed = 'signed';
    case Amended = 'amended';
    case Cancelled = 'cancelled';

    public function isTerminal(): bool
    {
        return in_array($this, [self::Signed, self::Amended, self::Cancelled], true);
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::InProgress], true);
    }
}
