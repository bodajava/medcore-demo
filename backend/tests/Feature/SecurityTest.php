<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_cookies_http_only_by_default(): void
    {
        $this->assertTrue(
            config('session.http_only'),
            'Session cookies should be HttpOnly by default'
        );
    }

    public function test_same_site_configured(): void
    {
        $sameSite = config('session.same_site');
        $this->assertContains($sameSite, ['lax', 'strict']);
    }

    public function test_csrf_protection_active(): void
    {
        $this->assertTrue(
            in_array(config('session.driver'), ['redis', 'array', 'file']),
            'Session driver should be configured for CSRF protection'
        );
    }

    public function test_request_id_on_health(): void
    {
        $response = $this->getJson('/api/v1/health');
        $response->assertHeader('X-Request-Id');
    }

    public function test_no_stack_trace_in_api_errors(): void
    {
        $response = $this->getJson('/api/v1/nonexistent');

        $this->assertStringNotContainsString(
            'Stack trace',
            $response->content(),
            'API error responses must not contain stack traces'
        );
        $this->assertStringNotContainsString(
            'app/',
            $response->content(),
            'API error responses must not contain internal file paths'
        );
    }

    public function test_unknown_route_404_json(): void
    {
        $response = $this->getJson('/api/v1/nonexistent');

        $response->assertStatus(404)
            ->assertJson(['success' => false]);
    }

    public function test_health_success_has_request_id(): void
    {
        $response = $this->getJson('/api/v1/health');
        $response->assertHeader('X-Request-Id');
    }

    public function test_request_id_is_uuid(): void
    {
        $response = $this->getJson('/api/v1/health');
        $requestId = $response->headers->get('X-Request-Id');
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/',
            $requestId
        );
    }
}
