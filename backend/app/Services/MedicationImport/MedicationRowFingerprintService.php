<?php

declare(strict_types=1);

namespace App\Services\MedicationImport;

/**
 * Computes a stable, deterministic fingerprint for a normalized catalog row.
 *
 * The fingerprint must be identical for the same logical medication across
 * repeated imports (same file, same data, different upload session), which
 * is what makes chunk processing idempotent and upserts safe.
 */
class MedicationRowFingerprintService
{
    /**
     * Identifier fields only: the fingerprint is stable for the same product
     * regardless of how descriptive attributes (brand, strength, pack size)
     * change between imports. This is what makes re-importing a corrected
     * file update the existing row instead of creating a new one, and what
     * makes chunk processing idempotent.
     */
    public const IDENTITY_FIELDS = [
        'source_code',
        'registration_number',
        'gtin',
        'barcode',
        'sku',
    ];

    public function forRow(array $row): string
    {
        $payload = [];

        foreach (self::IDENTITY_FIELDS as $field) {
            $value = $row[$field] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            if (is_array($value)) {
                continue;
            }

            $payload[$field] = mb_strtolower((string) $value);
        }

        if ($payload === []) {
            // A row with no identity at all still needs a deterministic
            // fingerprint; the validator flags this case separately.
            $payload['empty_identity'] = '1';
        }

        ksort($payload);

        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
