<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Foundation\Application;
use RuntimeException;

/**
 * Fail-fast guard that aborts the test suite unless it runs in a fully
 * isolated in-memory SQLite environment.
 *
 * RefreshDatabase is destructive to whichever database Laravel actually
 * resolved at runtime. A stale cached configuration (config:cache) or the
 * development .env can silently redirect the suite to the development
 * MariaDB, which erases local data.
 *
 * This guard is deliberately read-only: it inspects the resolved
 * configuration after the application boots and throws BEFORE any
 * migration, truncation, or database connection is attempted.
 */
final class TestIsolationGuard
{
    public const ERROR_ENV = 'Test suite aborted: APP_ENV must be "testing".';

    public const ERROR_CONNECTION = 'Test suite aborted: DB_CONNECTION must be "sqlite".';

    public const ERROR_DATABASE = 'Test suite aborted: DB_DATABASE must be ":memory:".';

    public const REMEDIATION = 'Run the suite via the isolated runner: php tests/run-isolated-tests.php (see docs/testing.md). No migrations or truncations were executed.';

    /** @var array{app_env: string, connection: string, database: string} */
    public const SAFE_CONTEXT = [
        'app_env' => 'testing',
        'connection' => 'sqlite',
        'database' => ':memory:',
    ];

    /**
     * Assert the given resolved context is the isolated test context.
     *
     * @param  array{app_env: string, connection: string, database: string}  $context
     */
    public static function assertSafe(array $context): void
    {
        if ($context['app_env'] !== 'testing') {
            throw new RuntimeException(self::ERROR_ENV.' Resolved: "'.$context['app_env']."\n".self::REMEDIATION);
        }

        if ($context['connection'] !== 'sqlite') {
            throw new RuntimeException(self::ERROR_CONNECTION.' Resolved: "'.$context['connection']."\n".self::REMEDIATION);
        }

        if ($context['database'] !== ':memory:') {
            throw new RuntimeException(self::ERROR_DATABASE.' Resolved: "'.$context['database']."\n".self::REMEDIATION);
        }
    }

    /**
     * Resolve the runtime configuration context of the booted application.
     *
     * @return array{app_env: string, connection: string, database: string}
     */
    public static function resolveContext(Application $app): array
    {
        $connection = (string) $app['config']->get('database.default', 'sqlite');

        return [
            'app_env' => (string) $app->environment(),
            'connection' => $connection,
            'database' => (string) $app['config']->get("database.connections.{$connection}.database", ''),
        ];
    }

    /**
     * Fail fast unless the booted application resolved the isolated context.
     */
    public static function assertSafeApplication(Application $app): void
    {
        self::assertSafe(self::resolveContext($app));
    }
}
