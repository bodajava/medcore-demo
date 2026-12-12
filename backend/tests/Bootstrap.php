<?php

declare(strict_types=1);

/**
 * PHPUnit bootstrap for the isolated test environment.
 *
 * Responsibilities, in order:
 *  1. Delete any stale cached application configuration
 *     (bootstrap/cache/config.php) so it cannot override the runtime
 *     database configuration and redirect the suite to the development
 *     MariaDB.
 *  2. Force the isolation environment variables into the real process
 *     environment BEFORE Laravel boots, so no development .env value can
 *     leak in.
 *  3. Load Composer's autoloader.
 *
 * The runtime guard (Tests\Support\TestIsolationGuard) re-verifies the
 * resolved configuration after the application boots and aborts the suite
 * with a clear safety error if anything still resolves to a non-isolated
 * database.
 */
$configCache = dirname(__DIR__).'/bootstrap/cache/config.php';

if (is_file($configCache)) {
    unlink($configCache);
}

$isolation = [
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DB_URL' => '',
];

foreach ($isolation as $key => $value) {
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
    putenv("{$key}={$value}");
}

unset($isolation, $key, $value, $configCache);

require __DIR__.'/../vendor/autoload.php';
