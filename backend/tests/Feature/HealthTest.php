<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_basic_health_returns_success(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'service' => 'medcore-backend',
                    'status' => 'ok',
                    'version' => 'v1',
                ],
                'error' => null,
            ]);
    }

    public function test_health_response_contract(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertJsonStructure([
            'success',
            'data' => ['service', 'status', 'version'],
            'error',
            'meta' => ['timestamp', 'requestId'],
        ]);
    }

    public function test_health_meta_contains_request_id(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertJsonStructure([
            'meta' => ['requestId'],
        ]);

        $requestId = $response->json('meta.requestId');
        $this->assertIsString($requestId);
        $this->assertNotEmpty($requestId);
    }

    public function test_health_meta_timestamp_is_iso8601_utc(): void
    {
        $response = $this->getJson('/api/v1/health');

        $timestamp = $response->json('meta.timestamp');
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/',
            $timestamp
        );
    }

    public function test_health_response_has_x_request_id_header(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertHeader('X-Request-Id');
    }

    public function test_dependencies_endpoint_contract(): void
    {
        $response = $this->getJson('/api/v1/health/dependencies');

        $response->assertJsonStructure([
            'success',
            'data' => ['dependencies' => ['mariadb', 'redis', 'minio']],
            'error',
            'meta' => ['timestamp', 'requestId'],
        ]);
    }

    public function test_unknown_api_route_returns_json_404(): void
    {
        $response = $this->getJson('/api/v1/nonexistent');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'data' => null,
                'error' => [
                    'code' => 'NOT_FOUND',
                ],
            ]);
    }

    public function test_valid_x_request_id_is_accepted(): void
    {
        $response = $this->getJson('/api/v1/health', [
            'X-Request-Id' => 'client-provided-id-123',
        ]);

        $response->assertStatus(200);
        $returnedId = $response->json('meta.requestId');
        $this->assertEquals('client-provided-id-123', $returnedId);
    }

    public function test_invalid_x_request_id_triggers_new_uuid(): void
    {
        $response = $this->getJson('/api/v1/health', [
            'X-Request-Id' => '<script>alert("xss")</script>',
        ]);

        $response->assertStatus(200);
        $returnedId = $response->json('meta.requestId');
        $this->assertMatchesRegularExpression(
            '/^[a-f0-9-]{36}$/',
            $returnedId
        );
    }

    public function test_oversized_x_request_id_triggers_new_uuid(): void
    {
        $response = $this->getJson('/api/v1/health', [
            'X-Request-Id' => str_repeat('a', 65),
        ]);

        $response->assertStatus(200);
        $returnedId = $response->json('meta.requestId');
        $this->assertMatchesRegularExpression(
            '/^[a-f0-9-]{36}$/',
            $returnedId
        );
    }

    public function test_empty_x_request_id_triggers_new_uuid(): void
    {
        $response = $this->getJson('/api/v1/health', [
            'X-Request-Id' => '',
        ]);

        $response->assertStatus(200);
        $returnedId = $response->json('meta.requestId');
        $this->assertMatchesRegularExpression(
            '/^[a-f0-9-]{36}$/',
            $returnedId
        );
    }

    public function test_api_404_uses_error_envelope(): void
    {
        $response = $this->getJson('/api/v1/health/nonexistent');

        $response->assertStatus(404);
        $response->assertJsonStructure([
            'success',
            'data',
            'error' => ['code', 'message', 'details'],
            'meta' => ['timestamp', 'requestId'],
        ]);
        $this->assertFalse($response->json('success'));
    }

    public function test_api_404_contains_request_id(): void
    {
        $response = $this->getJson('/api/v1/nonexistent');

        $response->assertStatus(404);
        $requestId = $response->json('meta.requestId');
        $this->assertIsString($requestId);
        $this->assertNotEmpty($requestId);
        $response->assertHeader('X-Request-Id');
    }

    public function test_health_endpoint_accepts_valid_symbols_in_request_id(): void
    {
        $response = $this->getJson('/api/v1/health', [
            'X-Request-Id' => 'req_123.456-ABC',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('req_123.456-ABC', $response->json('meta.requestId'));
    }

    public function test_validation_exception_returns_422_json(): void
    {
        $response = $this->postJson('/api/v1/health/validate', []);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'data' => null,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                ],
            ]);
    }

    public function test_validation_exception_contains_errors_in_details(): void
    {
        $response = $this->postJson('/api/v1/health/validate', []);

        $response->assertStatus(422);
        $details = $response->json('error.details');
        $this->assertIsArray($details);
        $this->assertNotEmpty($details);
    }

    public function test_validation_exception_has_x_request_id(): void
    {
        $response = $this->postJson('/api/v1/health/validate', []);

        $response->assertStatus(422);
        $response->assertHeader('X-Request-Id');
        $requestId = $response->json('meta.requestId');
        $this->assertIsString($requestId);
        $this->assertNotEmpty($requestId);
    }

    public function test_validation_exception_no_stack_trace(): void
    {
        $response = $this->postJson('/api/v1/health/validate', []);

        $response->assertStatus(422);
        $body = $response->getContent();
        $this->assertStringNotContainsString('Stack trace', $body);
        $this->assertStringNotContainsString('File:', $body);
        $this->assertStringNotContainsString('vendor/', $body);
    }

    public function test_validation_exception_uses_error_envelope(): void
    {
        $response = $this->postJson('/api/v1/health/validate', []);

        $response->assertStatus(422);
        $response->assertJsonStructure([
            'success',
            'data',
            'error' => ['code', 'message', 'details'],
            'meta' => ['timestamp', 'requestId'],
        ]);
        $this->assertFalse($response->json('success'));
    }

    public function test_validation_passes_with_valid_data(): void
    {
        $response = $this->postJson('/api/v1/health/validate', [
            'name' => 'test',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }
}
