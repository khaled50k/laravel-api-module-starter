<?php

namespace Modules\Role\Tests;

use Modules\Core\Tests\ModuleTestCase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleManagementTest extends ModuleTestCase
{
    public function test_admin_can_list_roles(): void
    {
        $response = $this->actingAsAdmin()->getJson('/api/v1/roles');

        $response->assertStatus(200)
            ->assertJsonStructure(['data']);
    }

    public function test_admin_can_create_role(): void
    {
        $response = $this->actingAsAdmin()->postJson('/api/v1/roles', [
            'name' => 'manager',
            'permissions' => ['view users'],
        ]);

        $this->assertApiResponse($response, 201);
        $this->assertDatabaseHas('roles', ['name' => 'manager']);
    }

    public function test_admin_can_view_role(): void
    {
        $role = Role::findByName('admin');

        $response = $this->actingAsAdmin()->getJson("/api/v1/roles/{$role->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'admin');
    }

    public function test_admin_can_update_role(): void
    {
        $role = Role::create(['name' => 'test-role', 'guard_name' => 'web']);

        $response = $this->actingAsAdmin()->putJson("/api/v1/roles/{$role->id}", [
            'name' => 'updated-role',
        ]);

        $this->assertApiResponse($response);
        $this->assertEquals('updated-role', $role->fresh()->name);
    }

    public function test_cannot_update_protected_roles(): void
    {
        $role = Role::findByName('super-admin');

        $response = $this->actingAsAdmin()->putJson("/api/v1/roles/{$role->id}", [
            'name' => 'hacked',
        ]);

        $response->assertStatus(403);
    }

    public function test_admin_can_delete_role(): void
    {
        $role = Role::create(['name' => 'deletable-role', 'guard_name' => 'web']);

        $response = $this->actingAsAdmin()->deleteJson("/api/v1/roles/{$role->id}");

        $this->assertApiResponse($response);
        $this->assertDatabaseMissing('roles', ['name' => 'deletable-role']);
    }

    public function test_cannot_delete_protected_roles(): void
    {
        $role = Role::findByName('super-admin');

        $response = $this->actingAsAdmin()->deleteJson("/api/v1/roles/{$role->id}");

        $response->assertStatus(403);
    }

    public function test_admin_can_sync_role_permissions(): void
    {
        $role = Role::create(['name' => 'test-role', 'guard_name' => 'web']);

        $response = $this->actingAsAdmin()->putJson("/api/v1/roles/{$role->id}/permissions", [
            'permissions' => ['view users', 'view roles'],
        ]);

        $this->assertApiResponse($response);
        $this->assertTrue($role->fresh()->hasPermissionTo('view users'));
        $this->assertTrue($role->fresh()->hasPermissionTo('view roles'));
    }

    public function test_admin_can_list_permissions(): void
    {
        $response = $this->actingAsAdmin()->getJson('/api/v1/permissions');

        $response->assertStatus(200)
            ->assertJsonStructure(['data']);
    }

    public function test_admin_can_list_grouped_permissions(): void
    {
        $response = $this->actingAsAdmin()->getJson('/api/v1/permissions/grouped');

        $response->assertStatus(200);
    }

    public function test_admin_can_create_permission(): void
    {
        $response = $this->actingAsAdmin()->postJson('/api/v1/permissions', [
            'name' => 'export data',
        ]);

        $this->assertApiResponse($response, 201);
        $this->assertDatabaseHas('permissions', ['name' => 'export data']);
    }

    public function test_admin_can_delete_permission(): void
    {
        $permission = Permission::create(['name' => 'deletable-permission', 'guard_name' => 'web']);

        $response = $this->actingAsAdmin()->deleteJson("/api/v1/permissions/{$permission->id}");

        $this->assertApiResponse($response);
        $this->assertDatabaseMissing('permissions', ['name' => 'deletable-permission']);
    }
}
