<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Permission definitions organized by module.
     */
    protected array $permissions = [
        // User permissions
        'view users',
        'create users',
        'update users',
        'delete users',

        // Role permissions
        'view roles',
        'create roles',
        'update roles',
        'delete roles',

        // Permission management
        'view permissions',
        'create permissions',
        'delete permissions',
        'assign roles',

        // Audit permissions
        'view audit-logs',
        'export audit-logs',

        // System permissions
        'access admin',
        'view dashboard',
        'manage settings',
    ];

    /**
     * Role definitions with their permissions.
     */
    protected array $roles = [
        'super-admin' => [
            // Super admin has all permissions via Gate::before
        ],
        'admin' => [
            'view users',
            'create users',
            'update users',
            'delete users',
            'view roles',
            'create roles',
            'update roles',
            'view permissions',
            'assign roles',
            'view audit-logs',
            'export audit-logs',
            'access admin',
            'view dashboard',
            'manage settings',
        ],
        'manager' => [
            'view users',
            'create users',
            'update users',
            'view roles',
            'assign roles',
            'view audit-logs',
            'access admin',
            'view dashboard',
        ],
        'user' => [
            'view dashboard',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        foreach ($this->permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Create roles and assign permissions
        foreach ($this->roles as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');

            if (! empty($permissions)) {
                $role->syncPermissions($permissions);
            }
        }

        $this->command->info('Roles and permissions seeded successfully!');
        $this->command->table(
            ['Role', 'Permissions Count'],
            collect($this->roles)->map(fn ($perms, $role) => [$role, count($perms)])->toArray()
        );
    }
}
