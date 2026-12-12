<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /**
     * Generate a sequential human-friendly document number for the given table,
     * e.g. Invoice -> "INV-000042". Column `id` must exist on the table.
     */
    public function generate(string $prefix, string $table): string
    {
        $maxId = (int) DB::table($table)->max('id');

        return $prefix.'-'.str_pad((string) ($maxId + 1), 6, '0', STR_PAD_LEFT);
    }
}
