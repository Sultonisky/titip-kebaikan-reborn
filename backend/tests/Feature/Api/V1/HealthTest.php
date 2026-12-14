<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_ok(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'service' => 'titip-kebaikan-api',
                'version' => 'v1',
            ]);
    }

    public function test_auth_user_requires_authentication(): void
    {
        $this->getJson('/api/v1/auth/user')->assertUnauthorized();
    }
}
