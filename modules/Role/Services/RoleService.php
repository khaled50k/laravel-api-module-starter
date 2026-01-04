<?php

declare(strict_types=1);

namespace Modules\Role\Services;

use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

class RoleService
{
    /**
     * Get all roles.
     */
    public function getAll(array $filters = []): Collection
    {
        $query = Role::query()->with('permissions');

        if (! empty($filters['search'])) {
            $query->where('name', 'like', "%{$filters['search']}%");
        }

        return $query->get();
    }

    /**
     * Get a role by ID.
     */
    public function getById(int|string $id): ?Role
    {
        return Role::find($id);
    }

    /**
     * Get a role by name.
     */
    public function getByName(string $name): ?Role
    {
        return Role::findByName($name);
    }

    /**
     * Create a new role.
     */
    public function create(array $data): Role
    {
        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => $data['guard_name'] ?? 'web',
        ]);

        if (! empty($data['permissions'])) {
            $role->syncPermissions($data['permissions']);
        }

        return $role->load('permissions');
    }

    /**
     * Update a role.
     */
    public function update(int|string $id, array $data): Role
    {
        $role = Role::findOrFail($id);

        if (isset($data['name'])) {
            $role->update(['name' => $data['name']]);
        }

        if (isset($data['permissions'])) {
            $role->syncPermissions($data['permissions']);
        }

        return $role->load('permissions');
    }

    /**
     * Delete a role.
     */
    public function destroy(int|string $id): bool
    {
        $role = Role::findOrFail($id);

        return (bool) $role->delete();
    }

    /**
     * Sync permissions for a role.
     */
    public function syncPermissions(int|string $id, array $permissions): Role
    {
        $role = Role::findOrFail($id);
        $role->syncPermissions($permissions);

        return $role->load('permissions');
    }

    /**
     * Get users with a specific role.
     */
    public function getUsersWithRole(string $roleName): Collection
    {
        $role = Role::findByName($roleName);

        return $role ? $role->users : collect();
    }
}
