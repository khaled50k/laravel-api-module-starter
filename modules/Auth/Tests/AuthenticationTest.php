<?php

namespace Modules\Auth\Tests;

use Modules\Core\Tests\ModuleTestCase;

class AuthenticationTest extends ModuleTestCase
{
    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New User',
            'email' => 'newuser@test.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'device_name' => 'test-device',
        ]);

        $this->assertApiResponse($response, 201);
        $response->assertJsonStructure(['data' => ['user', 'token', 'expires_at']]);

        $this->assertDatabaseHas('users', ['email' => 'newuser@test.com']);
    }

    public function test_registration_fails_with_weak_password(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New User',
            'email' => 'weak@test.com',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ]);

        $response->assertStatus(422);
    }

    public function test_user_can_login(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $this->regularUser->email,
            'password' => 'password', // Default factory password
            'device_name' => 'test-device',
        ]);

        $this->assertApiResponse($response);
        $response->assertJsonStructure(['data' => ['user', 'token']]);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $this->regularUser->email,
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->regularUser->update(['is_active' => false]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $this->regularUser->email,
            'password' => 'password',
        ]);

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_get_profile(): void
    {
        $response = $this->actingAsUser()
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertJsonPath('data.email', $this->regularUser->email);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $response = $this->getJson('/api/v1/auth/me');
        $response->assertStatus(401);
    }

    public function test_user_can_logout(): void
    {
        $response = $this->actingAsUser()
            ->postJson('/api/v1/auth/logout');

        $this->assertApiResponse($response);
    }

    public function test_user_can_logout_from_all_devices(): void
    {
        $response = $this->actingAsUser()
            ->postJson('/api/v1/auth/logout-all');

        $this->assertApiResponse($response);
        $this->assertEquals(0, $this->regularUser->fresh()->tokens()->count());
    }

    public function test_user_can_refresh_token(): void
    {
        $response = $this->actingAsUser()
            ->postJson('/api/v1/auth/refresh');

        $this->assertApiResponse($response);
        $response->assertJsonStructure(['data' => ['token', 'expires_at']]);
    }
}
