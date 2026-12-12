<?php

declare(strict_types=1);

namespace App\Services\MedicationImport;

/**
 * Row-level validation of normalized catalog rows. Produces structured
 * errors ({field, code, message}) recorded in medication_import_errors.
 *
 * Validation is strict enough to keep catalog data clean (uniqueness and
 * referential checks happen separately, at classification time, because
 * they require the database).
 */
class MedicationRowValidator
{
    public const MAX_LONG = 255;

    public const MAX_SHORT = 100;

    /**
     * @return list<array{field: string, code: string, message: string}>
     */
    public function validate(array $row): array
    {
        $errors = [];

        $name = (string) ($row['generic_name'] ?? '');
        $brand = (string) ($row['brand_name'] ?? '');
        $nameAr = (string) ($row['name_ar'] ?? '');

        if ($name === '' && $brand === '' && $nameAr === '') {
            $errors[] = [
                'field' => 'generic_name',
                'code' => 'NAME_REQUIRED',
                'message' => 'Row must contain at least one name (generic, brand or Arabic).',
            ];
        }

        $identifiers = [
            'gtin' => (string) ($row['gtin'] ?? ''),
            'registration_number' => (string) ($row['registration_number'] ?? ''),
            'barcode' => (string) ($row['barcode'] ?? ''),
            'source_code' => (string) ($row['source_code'] ?? ''),
            'sku' => (string) ($row['sku'] ?? ''),
        ];

        if (count(array_filter($identifiers)) === 0) {
            $errors[] = [
                'field' => 'gtin',
                'code' => 'IDENTIFIER_REQUIRED',
                'message' => 'Row must contain at least one identifier (GTIN, registration number, barcode, source code or SKU).',
            ];
        }

        foreach ($identifiers as $field => $value) {
            $this->validateIdentifier($field, $value, $errors);
        }

        $this->validateLength('generic_name', (string) ($row['generic_name'] ?? ''), $errors);
        $this->validateLength('brand_name', (string) ($row['brand_name'] ?? ''), $errors);
        $this->validateLength('name_ar', (string) ($row['name_ar'] ?? ''), $errors);
        $this->validateLength('scientific_name', (string) ($row['scientific_name'] ?? ''), $errors);
        $this->validateLength('active_ingredient', (string) ($row['active_ingredient'] ?? ''), $errors);
        $this->validateLength('dosage_form', (string) ($row['dosage_form'] ?? ''), $errors);
        $this->validateLength('strength_unit', (string) ($row['strength_unit'] ?? ''), $errors);
        $this->validateLength('route', (string) ($row['route'] ?? ''), $errors);
        $this->validateLength('package_unit', (string) ($row['package_unit'] ?? ''), $errors);
        $this->validateLength('manufacturer', (string) ($row['manufacturer'] ?? ''), $errors);
        $this->validateLength('country_of_origin', (string) ($row['country_of_origin'] ?? ''), $errors);
        $this->validateLength('atc_code', (string) ($row['atc_code'] ?? ''), $errors);

        $strengthValue = (string) ($row['strength_value'] ?? '');
        if ($strengthValue !== '' && ! is_numeric($strengthValue)) {
            $errors[] = [
                'field' => 'strength_value',
                'code' => 'STRENGTH_INVALID',
                'message' => 'Strength must be a numeric value.',
            ];
        }

        $packageSize = (string) ($row['package_size'] ?? '');
        if ($packageSize !== '' && (! is_numeric($packageSize) || (float) $packageSize <= 0)) {
            $errors[] = [
                'field' => 'package_size',
                'code' => 'PACKAGE_SIZE_INVALID',
                'message' => 'Package size must be a positive number.',
            ];
        }

        $atcCode = (string) ($row['atc_code'] ?? '');
        if ($atcCode !== '' && ! preg_match('/^[A-Za-z0-9]+$/', $atcCode)) {
            $errors[] = [
                'field' => 'atc_code',
                'code' => 'ATC_INVALID',
                'message' => 'ATC code may only contain letters and digits.',
            ];
        }

        $sectors = $row['sectors'] ?? [];
        if (is_array($sectors) && $sectors !== []) {
            $allowed = ['pharmacy', 'clinic', 'hospital'];
            foreach ($sectors as $sector) {
                if (! in_array($sector, $allowed, true)) {
                    $errors[] = [
                        'field' => 'sectors',
                        'code' => 'SECTOR_INVALID',
                        'message' => 'Sector must be one of: pharmacy, clinic, hospital.',
                    ];
                    break;
                }
            }
        }

        $status = (string) ($row['status'] ?? '');
        if ($status !== '' && ! in_array($status, ['active', 'inactive', 'discontinued'], true)) {
            $errors[] = [
                'field' => 'status',
                'code' => 'STATUS_INVALID',
                'message' => 'Status must be one of: active, inactive, discontinued.',
            ];
        }

        return $errors;
    }

    /**
     * @param  list<array{field: string, code: string, message: string}>  $errors
     */
    private function validateIdentifier(string $field, string $value, array &$errors): void
    {
        if ($value === '') {
            return;
        }

        if ($field === 'gtin') {
            if (! preg_match('/^\d+$/', $value)) {
                $errors[] = [
                    'field' => 'gtin',
                    'code' => 'GTIN_INVALID',
                    'message' => 'GTIN must contain digits only.',
                ];
            } elseif (! in_array(strlen($value), [8, 12, 13, 14], true)) {
                $errors[] = [
                    'field' => 'gtin',
                    'code' => 'GTIN_INVALID',
                    'message' => 'GTIN must be 8, 12, 13 or 14 digits.',
                ];
            }

            return;
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
            $errors[] = [
                'field' => $field,
                'code' => 'CONTROL_CHARACTER',
                'message' => 'Identifier contains control characters.',
            ];
        }

        $this->validateLength($field, $value, $errors);
    }

    /**
     * @param  list<array{field: string, code: string, message: string}>  $errors
     */
    private function validateLength(string $field, string $value, array &$errors): void
    {
        $max = in_array($field, ['generic_name', 'brand_name', 'name_ar', 'scientific_name', 'active_ingredient', 'manufacturer'], true)
            ? self::MAX_LONG
            : self::MAX_SHORT;

        if (mb_strlen($value) > $max) {
            $errors[] = [
                'field' => $field,
                'code' => 'TOO_LONG',
                'message' => "Field '{$field}' exceeds {$max} characters.",
            ];
        }
    }
}
