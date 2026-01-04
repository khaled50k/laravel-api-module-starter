<?php

declare(strict_types=1);

namespace Modules\User\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Modules\Core\Abstracts\BaseService;
use Modules\User\Repositories\UserRepository;

class UserService extends BaseService
{
    /**
     * Create a new service instance.
     */
    public function __construct(UserRepository $repository)
    {
        parent::__construct($repository);
    }

    /**
     * Get the typed repository.
     */
    protected function userRepository(): UserRepository
    {
        /** @var UserRepository */
        return $this->repository;
    }

    /**
     * Get all users with optional filters.
     */
    public function getAll(array $filters = []): Collection|LengthAwarePaginator
    {
        $perPage = $filters['per_page'] ?? 15;

        // Search filter
        if (! empty($filters['search'])) {
            return $this->userRepository()->search($filters['search'], $perPage);
        }

        // Role filter
        if (! empty($filters['role'])) {
            return $this->userRepository()->getByRole($filters['role'], $perPage);
        }

        // Active only filter
        if (! empty($filters['active_only'])) {
            return $this->userRepository()->getActiveUsers($perPage);
        }

        return $this->userRepository()->getAllWithRoles($perPage);
    }

    /**
     * Create a new user.
     */
    public function store(array $data): User
    {
        // Hash password if provided
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        // Set default values
        $data['is_active'] = $data['is_active'] ?? true;

        $user = $this->repository->create($data);

        // Assign role if provided
        if (! empty($data['role'])) {
            $user->assignRole($data['role']);
        } elseif (! empty($data['roles'])) {
            $user->syncRoles($data['roles']);
        }

        return $user->load('roles');
    }

    /**
     * Update an existing user.
     */
    public function update(int|string $id, array $data): User
    {
        // Hash password if being updated
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $user = $this->repository->update($id, $data);

        // Sync roles if provided
        if (isset($data['roles'])) {
            $user->syncRoles($data['roles']);
        }

        return $user->load('roles');
    }

    /**
     * Update user password.
     */
    public function updatePassword(int|string $id, string $password): User
    {
        return $this->repository->update($id, [
            'password' => Hash::make($password),
        ]);
    }

    /**
     * Deactivate a user.
     */
    public function deactivate(int|string $id): User
    {
        return $this->userRepository()->deactivate($id);
    }

    /**
     * Activate a user.
     */
    public function activate(int|string $id): User
    {
        return $this->userRepository()->activate($id);
    }

    /**
     * Find user by email.
     */
    public function findByEmail(string $email): ?User
    {
        return $this->userRepository()->findByEmail($email);
    }

    /**
     * Search users.
     */
    public function search(string $query, int $perPage = 15): LengthAwarePaginator
    {
        return $this->userRepository()->search($query, $perPage);
    }

    /**
     * Get recently registered users.
     */
    public function getRecentlyRegistered(int $days = 7, int $limit = 10): Collection
    {
        return $this->userRepository()->getRecentlyRegistered($days, $limit);
    }

    /**
     * Assign role to user.
     */
    public function assignRole(int|string $userId, string $role): User
    {
        $user = $this->repository->findOrFail($userId);
        $user->assignRole($role);

        return $user->load('roles');
    }

    /**
     * Remove role from user.
     */
    public function removeRole(int|string $userId, string $role): User
    {
        $user = $this->repository->findOrFail($userId);
        $user->removeRole($role);

        return $user->load('roles');
    }

    /**
     * Sync user roles.
     */
    public function syncRoles(int|string $userId, array $roles): User
    {
        $user = $this->repository->findOrFail($userId);
        $user->syncRoles($roles);

        return $user->load('roles');
    }

    /**
     * Get user permissions.
     */
    public function getPermissions(int|string $userId): array
    {
        $user = $this->repository->findOrFail($userId);

        return [
            'all_permissions' => $user->getAllPermissions()->pluck('name'),
            'direct_permissions' => $user->getDirectPermissions()->pluck('name'),
            'permissions_via_roles' => $user->getPermissionsViaRoles()->pluck('name'),
            'roles' => $user->roles->pluck('name'),
        ];
    }

    /**
     * Sync user direct permissions.
     */
    public function syncUserPermissions(int|string $userId, array $permissions): User
    {
        $user = $this->repository->findOrFail($userId);
        $user->syncPermissions($permissions);

        return $user;
    }

    /**
     * Give a direct permission to user.
     */
    public function givePermission(int|string $userId, string $permission): User
    {
        $user = $this->repository->findOrFail($userId);

        if ($user->hasDirectPermission($permission)) {
            throw new \InvalidArgumentException('User already has this direct permission');
        }

        $user->givePermissionTo($permission);

        return $user;
    }

    /**
     * Revoke a direct permission from user.
     */
    public function revokePermission(int|string $userId, string $permission): User
    {
        $user = $this->repository->findOrFail($userId);

        if (! $user->hasDirectPermission($permission)) {
            throw new \InvalidArgumentException('User does not have this direct permission');
        }

        $user->revokePermissionTo($permission);

        return $user;
    }
}
