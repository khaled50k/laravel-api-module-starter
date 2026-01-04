<?php

namespace Modules\Core\Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

abstract class ModuleTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $regularUser;
    protected string $adminToken;
    protected string $userToken;

    protected function setUp(): void
    {
        parent::setUp();

        // Disable rate limiting for tests by overriding the limiter
        \Illuminate\Support\Facades\RateLimiter::for('auth', function () {
            return \Illuminate\Cache\RateLimiting\Limit::none();
        });

        $this->setUpRolesAndPermissions();
        $this->setUpUsers();
    }

    protected function setUpRolesAndPermissions(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'view users',
            'create users',
            'update users',
            'delete users',
            'view roles',
            'create roles',
            'update roles',
            'delete roles',
            'assign roles',
            'view permissions',
            'create permissions',
            'delete permissions',
            'view audit-logs',
            'export audit-logs',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Create Roles
        $superAdminRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdminRole->givePermissionTo(Permission::all());

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo([
            'view users',
            'create users',
            'update users',
            'view roles',
            'assign roles',
            'view permissions',
            'view audit-logs',
        ]);

        Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
    }

    protected function setUpUsers(): void
    {
        $this->admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'is_active' => true,
        ]);
        $this->admin->assignRole('super-admin');
        $this->adminToken = $this->admin->createToken('test-admin')->plainTextToken;

        $this->regularUser = User::factory()->create([
            'name' => 'Regular User',
            'email' => 'user@test.com',
            'is_active' => true,
        ]);
        $this->regularUser->assignRole('user');
        $this->userToken = $this->regularUser->createToken('test-user')->plainTextToken;
    }

    protected function actingAsAdmin()
    {
        return $this->withHeader('Authorization', "Bearer {$this->adminToken}");
    }

    protected function actingAsUser()
    {
        return $this->withHeader('Authorization', "Bearer {$this->userToken}");
    }

    protected function assertApiResponse($response, int $status = 200)
    {
        $response->assertStatus($status);
        if ($status >= 200 && $status < 300) {
            $response->assertJson(['success' => true]);
        }
    }
}
