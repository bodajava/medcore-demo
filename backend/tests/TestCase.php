<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\TestIsolationGuard;

abstract class TestCase extends BaseTestCase
{
    /**
     * Creates the application and fails fast unless it resolved the
     * isolated in-memory SQLite test context.
     *
     * Runs before RefreshDatabase can execute any migration or truncation.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        TestIsolationGuard::assertSafeApplication($app);

        return $app;
    }
}
