<?php

declare(strict_types=1);

namespace App\Services\Procurement;

use App\Exceptions\Procurement\AccountingConfigurationRequiredException;
use App\Models\Company;
use App\Support\MoneyMath;

/**
 * Resolves the inventory accounting account codes configured per company.
 *
 * Configuration lives in the company settings JSON under the "procurement"
 * key, e.g.:
 *
 *   settings.procurement = {
 *     "inventory_account": "1200",
 *     "grni_account": "2100",
 *     "ap_account": "2101",
 *     "expense_account": "5000"
 *   }
 *
 * Missing configuration is a hard error (ACCOUNTING_CONFIGURATION_REQUIRED);
 * auto-post skipping is never reported as success.
 */
final class ProcurementAccountingConfig
{
    public const INVENTORY_ACCOUNT = 'inventory_account';

    public const GRNI_ACCOUNT = 'grni_account';

    public const AP_ACCOUNT = 'ap_account';

    public const EXPENSE_ACCOUNT = 'expense_account';

    /**
     * @return array{inventory_account: string, grni_account: string, ap_account: string, expense_account: string}
     */
    public function resolve(Company $company): array
    {
        $settings = $company->settings;

        /** @var array<string, mixed> $procurement */
        $procurement = is_array($settings) && is_array($settings['procurement'] ?? null)
            ? $settings['procurement']
            : [];

        $required = [
            self::INVENTORY_ACCOUNT,
            self::GRNI_ACCOUNT,
            self::AP_ACCOUNT,
            self::EXPENSE_ACCOUNT,
        ];

        $resolved = [];

        foreach ($required as $key) {
            $code = $procurement[$key] ?? null;

            if (! is_string($code) || $code === '') {
                throw new AccountingConfigurationRequiredException(
                    "Inventory accounting account '{$key}' is not configured for this company.",
                );
            }

            $resolved[$key] = $code;
        }

        return $resolved;
    }

    /**
     * @param  array{inventory_account?: string|null, grni_account?: string|null, ap_account?: string|null, expense_account?: string|null}  $config
     */
    public function save(Company $company, array $config): Company
    {
        $settings = is_array($company->settings) ? $company->settings : [];
        $procurement = is_array($settings['procurement'] ?? null) ? $settings['procurement'] : [];

        $keys = [self::INVENTORY_ACCOUNT, self::GRNI_ACCOUNT, self::AP_ACCOUNT, self::EXPENSE_ACCOUNT];

        foreach ($keys as $key) {
            if (array_key_exists($key, $config) && $config[$key] !== null) {
                $procurement[$key] = (string) $config[$key];
            }
        }

        $settings['procurement'] = $procurement;
        $company->update(['settings' => $settings]);

        return $company->fresh();
    }

    public static function money(string $amount): string
    {
        return MoneyMath::max($amount, '0');
    }
}
