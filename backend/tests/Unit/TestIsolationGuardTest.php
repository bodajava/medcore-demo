<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\TestIsolationGuard;

class TestIsolationGuardTest extends TestCase
{
    public function test_accepts_the_isolated_in_memory_sqlite_context(): void
    {
        TestIsolationGuard::assertSafe(TestIsolationGuard::SAFE_CONTEXT);

        $this->addToAssertionCount(1);
    }

    public function test_rejects_non_testing_environment(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_ENV');

        TestIsolationGuard::assertSafe([
            'app_env' => 'local',
            'connection' => 'sqlite',
            'database' => ':memory:',
        ]);
    }

    public function test_rejects_production_environment(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_ENV');

        TestIsolationGuard::assertSafe([
            'app_env' => 'production',
            'connection' => 'sqlite',
            'database' => ':memory:',
        ]);
    }

    public function test_rejects_mysql_connection(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DB_CONNECTION');

        TestIsolationGuard::assertSafe([
            'app_env' => 'testing',
            'connection' => 'mysql',
            'database' => ':memory:',
        ]);
    }

    public function test_rejects_mariadb_connection(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DB_CONNECTION');

        TestIsolationGuard::assertSafe([
            'app_env' => 'testing',
            'connection' => 'mariadb',
            'database' => ':memory:',
        ]);
    }

    public function test_rejects_file_based_sqlite_database(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DB_DATABASE');

        TestIsolationGuard::assertSafe([
            'app_env' => 'testing',
            'connection' => 'sqlite',
            'database' => database_path('database.sqlite'),
        ]);
    }

    public function test_rejects_non_memory_database_name(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DB_DATABASE');

        TestIsolationGuard::assertSafe([
            'app_env' => 'testing',
            'connection' => 'sqlite',
            'database' => 'medcore',
        ]);
    }

    public function test_error_message_does_not_run_migrations_or_truncations(): void
    {
        try {
            TestIsolationGuard::assertSafe([
                'app_env' => 'testing',
                'connection' => 'mysql',
                'database' => 'medcore',
            ]);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('No migrations or truncations were executed', $e->getMessage());
            $this->assertStringContainsString('run-isolated-tests.php', $e->getMessage());
        }
    }
}
