<?php

namespace Modules\Auth\Tests;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Modules\Core\Tests\ModuleTestCase;

class PasswordResetTest extends ModuleTestCase
{
    // Note: ModuleTestCase already sets up users, but we'll use a clean user for these tests if needed

    public function test_user_can_request_password_reset_link(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $this->regularUser->email,
        ]);

        $this->assertApiResponse($response);

        Notification::assertSentTo($this->regularUser, ResetPassword::class);
    }

    public function test_password_reset_fails_for_invalid_email(): void
    {
        $response = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'nonexistent@test.com',
        ]);

        $response->assertStatus(422);
    }

    public function test_user_can_reset_password_with_valid_token(): void
    {
        $token = Password::createToken($this->regularUser);

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email' => $this->regularUser->email,
            'token' => $token,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $this->assertApiResponse($response);

        // Verify password was changed
        $this->assertTrue(
            Hash::check('NewPassword123!', $this->regularUser->fresh()->password)
        );
    }

    public function test_password_reset_fails_with_invalid_token(): void
    {
        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email' => $this->regularUser->email,
            'token' => 'invalid-token',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertStatus(400);
    }

    public function test_password_reset_requires_strong_password(): void
    {
        $token = Password::createToken($this->regularUser);

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email' => $this->regularUser->email,
            'token' => $token,
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ]);

        $response->assertStatus(422);
    }
}
