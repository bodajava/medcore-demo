<?php

declare(strict_types=1);

namespace App\Services\MedicationImport;

/**
 * Maps raw header cells onto canonical catalog fields, applying the
 * wizard-provided column mapping and per-field defaults. Also exposes the
 * recognized aliases (English + Arabic) used for header detection.
 */
class MedicationRowNormalizer
{
    /**
     * Canonical field => list of accepted header names (English + Arabic).
     * Keys are the columns stored on the catalog item.
     *
     * @return array<string, list<string>>
     */
    public static function aliases(): array
    {
        return [
            'source_code' => ['source_code', 'source code', 'code', 'كود', 'الكود', 'رمز المصدر', 'الرمز'],
            'registration_number' => ['registration_number', 'registration no', 'reg_no', 'رقم التسجيل', 'رقم التسجيل الصحي', 'رقم الترخيص'],
            'gtin' => ['gtin', 'gtin14', 'ean', 'ean13', 'upc', 'barcode_gtin', 'الباركود العالمي', 'باركود gtin', 'الترميز العالمي'],
            'barcode' => ['barcode', 'bar_code', 'bar code', 'الباركود', 'الرمز الشريطي'],
            'sku' => ['sku', 'stock_keeping_unit', 'كود المخزون', 'رقم الصنف', 'كود الصنف'],
            'generic_name' => ['generic_name', 'generic name', 'scientific_name_alt', 'الاسم العلمي', 'الاسم العام', 'الاسم العلمي للدواء'],
            'brand_name' => ['brand_name', 'brand name', 'trade_name', 'product_name', 'الاسم التجاري', 'اسم العلامة التجارية', 'الاسم الدوائي'],
            'name_ar' => ['name_ar', 'arabic_name', 'name (arabic)', 'الاسم بالعربية', 'الاسم العربي'],
            'scientific_name' => ['scientific_name', 'scientific name', 'in', 'الاسم العلمي الكامل'],
            'active_ingredient' => ['active_ingredient', 'active ingredient', 'api', 'المادة الفعالة', 'المادة الفعّالة'],
            'dosage_form' => ['dosage_form', 'dosage form', 'form', 'الشكل الصيدلاني', 'الشكل الدوائي', 'الصيغة'],
            'strength_value' => ['strength_value', 'strength', 'concentration', 'التركيز', 'القوة', 'جرعة المادة الفعالة'],
            'strength_unit' => ['strength_unit', 'strength unit', 'unit of strength', 'وحدة التركيز', 'وحدة القوة'],
            'route' => ['route', 'route of administration', 'administration route', 'طريقة الاستخدام', 'طريق الإعطاء', 'طريقة التعاطي'],
            'package_size' => ['package_size', 'package size', 'pack size', 'حجم العبوة', 'مقاس العبوة', 'عدد الوحدات'],
            'package_unit' => ['package_unit', 'package unit', 'unit', 'وحدة العبوة', 'الوحدة', 'وحدة التعبئة'],
            'manufacturer' => ['manufacturer', 'company', 'pharma company', 'الشركة المصنعة', 'المصنع', 'الشركة المنتجة'],
            'country_of_origin' => ['country_of_origin', 'country of origin', 'origin country', 'بلد المنشأ', 'بلد التصنيع', 'المنشأ'],
            'atc_code' => ['atc_code', 'atc', 'atc code', 'كود atc', 'الرمز التصنيفي'],
            'controlled_substance' => ['controlled_substance', 'controlled', 'is_controlled', 'مادة خاضعة', 'مخدر', 'مراقبة', 'مادة مخدرة'],
            'requires_prescription' => ['requires_prescription', 'prescription', 'rx_required', 'بوصفة', 'يتطلب وصفة', 'روشتة', 'وصفة طبية'],
            'cold_chain' => ['cold_chain', 'cold storage', 'refrigerated', 'سلسلة التبريد', 'تبريد', 'مبرد'],
            'sectors' => ['sectors', 'sector', 'توزيع القطاعات', 'القطاعات', 'القطاع'],
            'status' => ['status', 'state', 'الحالة', 'حالة العنصر'],
        ];
    }

    /**
     * Build a position map: column index => canonical field, resolved from
     * the wizard mapping (canonical => header name).
     *
     * @param  list<string>  $headers
     * @param  array<string, string>  $mapping  canonical field => header name
     * @return array<int, string>
     */
    public function positionsForHeaders(array $headers, array $mapping): array
    {
        $positions = [];

        foreach ($mapping as $field => $header) {
            if (! is_string($field) || ! is_string($header) || $field === '' || $header === '') {
                continue;
            }

            $index = $this->findHeaderIndex($headers, $header);
            if ($index !== null) {
                $positions[$index] = $field;
            }
        }

        return $positions;
    }

    /**
     * Normalize one raw data row into a canonical array.
     *
     * @param  list<string>  $raw
     * @param  array<int, string>  $positions  column index => canonical field
     * @param  array<string, mixed>  $defaults  canonical field => fallback value
     * @return array<string, mixed>
     */
    public function normalizeRow(array $raw, array $positions, array $defaults = []): array
    {
        $row = [];

        foreach ($positions as $index => $field) {
            $value = $raw[$index] ?? '';
            if (! is_string($value)) {
                $value = '';
            }

            $row[$field] = $this->normalizeField($field, $value);
        }

        foreach ($defaults as $field => $value) {
            if (! array_key_exists($field, $row) || $row[$field] === '' || $row[$field] === null) {
                $row[$field] = $this->normalizeField((string) $field, $value);
            }
        }

        return $row;
    }

    /**
     * Normalize a single value for a canonical field.
     */
    public function normalizeField(string $field, mixed $value): mixed
    {
        if ($value === null) {
            return '';
        }

        $string = (string) $value;
        $string = $this->toLatinDigits(trim($string));

        return match ($field) {
            'controlled_substance', 'requires_prescription', 'cold_chain' => $this->toBoolean($string),
            'strength_value', 'package_size', 'reorder_level' => $this->toDecimal($string),
            'sectors' => $this->toSectors($string),
            default => $string,
        };
    }

    public function toBoolean(string $value): bool
    {
        $normalized = mb_strtolower(trim($value));

        return match ($normalized) {
            '1', 'true', 'yes', 'y', 'نعم', 'فعّال', 'فعال', 'مفعل', 'مخدر', 'خاضع' => true,
            '0', 'false', 'no', 'n', 'لا', 'غير فعال', 'معطل', 'غير خاضع' => false,
            default => false,
        };
    }

    public function toDecimal(string $value): string
    {
        $normalized = trim($value);
        if ($normalized === '') {
            return '';
        }

        // Accept both comma and dot as the decimal separator, normalizing to dot.
        $normalized = str_replace(',', '.', $normalized);

        if (! is_numeric($normalized)) {
            return '';
        }

        return (string) (float) $normalized;
    }

    /**
     * @return list<string>
     */
    public function toSectors(string $value): array
    {
        $sectors = [];

        foreach (explode(',', $value) as $part) {
            $part = mb_strtolower(trim($part));
            if ($part === '') {
                continue;
            }

            $sectors[] = match ($part) {
                'صيدلية', 'الصيدلية' => 'pharmacy',
                'عيادة', 'عيادات' => 'clinic',
                'مستشفى', 'المستشفى' => 'hospital',
                default => $part,
            };
        }

        return array_values(array_unique($sectors));
    }

    /**
     * Convert Arabic-Indic and Eastern Arabic-Indic digits to Latin digits.
     */
    public function toLatinDigits(string $value): string
    {
        return strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    /**
     * @param  list<string>  $headers
     */
    private function findHeaderIndex(array $headers, string $header): ?int
    {
        $needle = mb_strtolower(trim($header));
        if ($needle === '') {
            return null;
        }

        foreach ($headers as $index => $candidate) {
            if (mb_strtolower(trim((string) $candidate)) === $needle) {
                return $index;
            }
        }

        return null;
    }
}
