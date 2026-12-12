<?php

declare(strict_types=1);

namespace App\Enums;

enum MedicationImportStatus: string
{
    case Uploaded = 'uploaded';
    case Validating = 'validating';
    case Ready = 'ready';
    case Queued = 'queued';
    case Processing = 'processing';
    case Paused = 'paused';
    case Completed = 'completed';
    case CompletedWithErrors = 'completed_with_errors';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    /** Terminal statuses: progress polling must stop. */
    public static function terminal(): array
    {
        return [
            self::Completed->value,
            self::CompletedWithErrors->value,
            self::Failed->value,
            self::Cancelled->value,
        ];
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Non-terminal statuses: cancellation is allowed. */
    public static function nonTerminal(): array
    {
        $terminal = self::terminal();

        return array_values(array_filter(
            self::cases(),
            fn (self $status): bool => ! in_array($status->value, $terminal, true),
        ));
    }
}
