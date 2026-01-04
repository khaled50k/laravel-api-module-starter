<?php

namespace Modules\User\Tests;

use Modules\Core\Tests\ModuleTestCase;
use App\Models\User;

class UserManagementTest extends ModuleTestCase
{
    public function test_admin_can_list_users(): void
    {
        $response = $this->actingAsAdmin()->getJson('/api/v1/users');

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_admin_can_create_user(): void
    {
        $response = $this->actingAsAdmin()->postJson('/api/v1/users', [
            'name' => 'New Created User',
            'email' => 'created@test.com',
            'password' => 'Password123!',
            'roles' => ['user'],
        ]);

        $this->assertApiResponse($response, 201);
        $this->assertDatabaseHas('users', ['email' => 'created@test.com']);
    }

    public function test_admin_can_view_user(): void
    {
        $response = $this->actingAsAdmin()->getJson("/api/v1/users/{$this->regularUser->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.email', $this->regularUser->email);
    }

    public function test_admin_can_update_user(): void
    {
        $response = $this->actingAsAdmin()->putJson("/api/v1/users/{$this->regularUser->id}", [
            'name' => 'Updated Name',
        ]);

        $this->assertApiResponse($response);
        $this->assertEquals('Updated Name', $this->regularUser->fresh()->name);
    }

    public function test_admin_can_delete_user(): void
    {
        $userToDelete = User::factory()->create();

        $response = $this->actingAsAdmin()->deleteJson("/api/v1/users/{$userToDelete->id}");

        $this->assertApiResponse($response);
        $this->assertSoftDeleted('users', ['id' => $userToDelete->id]);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $response = $this->actingAsAdmin()->deleteJson("/api/v1/users/{$this->admin->id}");

        $response->assertStatus(403);
    }

    public function test_admin_can_deactivate_user(): void
    {
        $response = $this->actingAsAdmin()->postJson("/api/v1/users/{$this->regularUser->id}/deactivate");

        $this->assertApiResponse($response);
        $this->assertFalse($this->regularUser->fresh()->is_active);
    }

    public function test_admin_can_activate_user(): void
    {
        $this->regularUser->update(['is_active' => false]);

        $response = $this->actingAsAdmin()->postJson("/api/v1/users/{$this->regularUser->id}/activate");

        $this->assertApiResponse($response);
        $this->assertTrue($this->regularUser->fresh()->is_active);
    }

    public function test_admin_can_sync_user_roles(): void
    {
        $response = $this->actingAsAdmin()->putJson("/api/v1/users/{$this->regularUser->id}/roles", [
            'roles' => ['user'],
        ]);

        $this->assertApiResponse($response);
        $this->assertTrue($this->regularUser->fresh()->hasRole('user'));
    }

    public function test_admin_can_view_user_permissions(): void
    {
        $response = $this->actingAsAdmin()->getJson("/api/v1/users/{$this->regularUser->id}/permissions");

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => ['all_permissions', 'direct_permissions', 'roles']]);
    }

    public function test_admin_can_sync_user_permissions(): void
    {
        $response = $this->actingAsAdmin()->putJson("/api/v1/users/{$this->regularUser->id}/permissions", [
            'permissions' => ['view users', 'create users'],
        ]);

        $this->assertApiResponse($response);
        $this->assertTrue($this->regularUser->fresh()->hasDirectPermission('view users'));
        $this->assertTrue($this->regularUser->fresh()->hasDirectPermission('create users'));
    }

    public function test_admin_can_give_direct_permission(): void
    {
        $response = $this->actingAsAdmin()->postJson("/api/v1/users/{$this->regularUser->id}/permissions", [
            'permission' => 'view users',
        ]);

        $this->assertApiResponse($response);
        $this->assertTrue($this->regularUser->fresh()->hasDirectPermission('view users'));
    }

    public function test_admin_can_revoke_direct_permission(): void
    {
        $this->regularUser->givePermissionTo('view users');

        $response = $this->actingAsAdmin()->deleteJson("/api/v1/users/{$this->regularUser->id}/permissions", [
            'permission' => 'view users',
        ]);

        $this->assertApiResponse($response);
        $this->assertFalse($this->regularUser->fresh()->hasDirectPermission('view users'));
    }

    public function test_validation_fails_for_invalid_role(): void
    {
        $response = $this->actingAsAdmin()->putJson("/api/v1/users/{$this->regularUser->id}/roles", [
            'roles' => ['non_existent_role'],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['roles.0']);
    }

    public function test_validation_fails_for_invalid_permission(): void
    {
        $response = $this->actingAsAdmin()->postJson("/api/v1/users/{$this->regularUser->id}/permissions", [
            'permission' => 'non_existent_permission',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['permission']);
    }

    public function test_idempotency_of_role_assignment(): void
    {
        $this->regularUser->assignRole('user');

        $response = $this->actingAsAdmin()->putJson("/api/v1/users/{$this->regularUser->id}/roles", [
            'roles' => ['user', 'user'],
        ]);

        $this->assertApiResponse($response);
        // Should only have 1 role
        $this->assertCount(1, $this->regularUser->fresh()->roles);
    }

    public function test_unauthorized_user_cannot_manage_users(): void
    {
        $response = $this->actingAsUser()->getJson('/api/v1/users');

        $response->assertStatus(403);
    }
}
