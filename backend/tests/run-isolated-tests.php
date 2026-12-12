<?php

declare(strict_types=1);

/**
 * Isolated test runner used by `composer test`.
 *
 * Spawns PHPUnit in a dedicated child process guaranteed to run with:
 *   - APP_ENV=testing
 *   - DB_CONNECTION=sqlite
 *   - DB_DATABASE=:memory:
 *   - stale cached application configuration removed
 *
 * The child can therefore never resolve the development MariaDB database.
 * Arguments are forwarded to PHPUnit (e.g. --filter, --testsuite).
 */
$base = dirname(__DIR__);

$configCache = $base.'/bootstrap/cache/config.php';
if (is_file($configCache)) {
    unlink($configCache);
}

$env = array_filter(array_merge($_ENV, $_SERVER, [
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DB_URL' => '',
    'QUEUE_CONNECTION' => 'sync',
    'MEDICATION_IMPORT_DISK' => 'local',
]), 'is_scalar');

$command = [
    PHP_BINARY,
    $base.'/vendor/bin/phpunit',
    ...array_slice($argv, 1),
];

$process = proc_open($command, [
    0 => ['pipe', 'r'],
    1 => STDOUT,
    2 => STDERR,
], $pipes, $base, $env);

if (! is_resource($process)) {
    fwrite(STDERR, "Failed to start the isolated PHPUnit process.\n");
    exit(1);
}

fclose($pipes[0]);

exit(proc_close($process));
