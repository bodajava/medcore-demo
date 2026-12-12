<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Support\Facades\DB;
use Tests\Support\TestIsolationGuard;
use Tests\TestCase;

class TestIsolationRuntimeTest extends TestCase
{
    public function test_app_runs_in_testing_environment(): void
    {
        $this->assertSame('testing', $this->app->environment());
    }

    public function test_resolved_connection_is_in_memory_sqlite(): void
    {
        $context = TestIsolationGuard::resolveContext($this->app);

        $this->assertSame('sqlite', $context['connection']);
        $this->assertSame(':memory:', $context['database']);
    }

    public function test_runtime_guard_accepts_the_booted_application(): void
    {
        TestIsolationGuard::assertSafeApplication($this->app);

        $this->addToAssertionCount(1);
    }

    public function test_cached_configuration_is_not_loaded(): void
    {
        $this->assertFalse($this->app->configurationIsCached());
    }

    public function test_database_driver_is_sqlite(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
    }
}
