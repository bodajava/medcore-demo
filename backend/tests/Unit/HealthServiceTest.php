<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Health\HealthService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HealthServiceTest extends TestCase
{
    #[Test]
    public function it_returns_basic_health_info(): void
    {
        $service = app(HealthService::class);
        $result = $service->basic();

        $this->assertEquals('medcore-backend', $result['service']);
        $this->assertEquals('ok', $result['status']);
        $this->assertEquals('v1', $result['version']);
    }

    #[Test]
    public function it_returns_dependency_keys(): void
    {
        $service = app(HealthService::class);
        $result = $service->dependencies();

        $this->assertArrayHasKey('mariadb', $result);
        $this->assertArrayHasKey('redis', $result);
        $this->assertArrayHasKey('minio', $result);
    }

    #[Test]
    public function basic_health_does_not_write_to_any_store(): void
    {
        $service = app(HealthService::class);
        $result = $service->basic();

        $this->assertArrayNotHasKey('cache_write', $result);
        $this->assertArrayNotHasKey('session', $result);
    }

    #[Test]
    public function all_up_returns_boolean(): void
    {
        $service = app(HealthService::class);
        $result = $service->allUp();

        $this->assertIsBool($result);
    }

    #[Test]
    public function dependency_values_are_strings(): void
    {
        $service = app(HealthService::class);
        $result = $service->dependencies();

        foreach ($result as $key => $value) {
            $this->assertIsString($value, "Dependency {$key} must be a string");
            $this->assertContains($value, ['up', 'down'], "Dependency {$key} must be 'up' or 'down'");
        }
    }
}
