<?php

declare(strict_types=1);

namespace Modules\User\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\Abstracts\BaseController;
use Modules\User\Requests\CreateUserRequest;
use Modules\User\Requests\GivePermissionRequest;
use Modules\User\Requests\RevokePermissionRequest;
use Modules\User\Requests\SyncPermissionsRequest;
use Modules\User\Requests\SyncRolesRequest;
use Modules\User\Requests\UpdateUserRequest;
use Modules\User\Resources\UserResource;
use Modules\User\Services\UserService;

class UserController extends BaseController
{
    public function __construct(
        protected UserService $userService
    ) {}

    /**
     * Get all users with optional filters.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('view users');

        $users = $this->userService->getAll($request->all());

        if ($users instanceof \Illuminate\Pagination\LengthAwarePaginator) {
            return $this->paginated($users, UserResource::class);
        }

        return $this->success(
            UserResource::collection($users),
            'Users retrieved successfully'
        );
    }

    /**
     * Get a specific user.
     */
    public function show(string $id): JsonResponse
    {
        $this->authorize('view users');

        $user = $this->userService->getById($id);

        if (! $user) {
            return $this->notFound('User not found');
        }

        $user->load('roles', 'permissions');

        return $this->success(
            new UserResource($user),
            'User retrieved successfully'
        );
    }

    /**
     * Create a new user.
     */
    public function store(CreateUserRequest $request): JsonResponse
    {
        $this->authorize('create users');

        $user = $this->userService->store($request->validated());

        // Log activity
        activity()
            ->performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['roles' => $request->input('roles', [])])
            ->log('User created');

        return $this->created(
            new UserResource($user),
            'User created successfully'
        );
    }
            
    /**
     * Update a user.
     */
    public function update(UpdateUserRequest $request, string $id): JsonResponse
    {
        $user = $this->userService->getById($id);

        if (! $user) {
            return $this->notFound('User not found');
        }

        $user = $this->userService->update($id, $request->validated());

        // Log activity
        activity()
            ->performedOn($user)
            ->causedBy($request->user())
            ->log('User updated');

        return $this->success(
            new UserResource($user),
            'User updated successfully'
        );
    }

    /**
     * Delete a user.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->authorize('delete users');

        $user = $this->userService->getById($id);

        if (! $user) {
            return $this->notFound('User not found');
        }

        // Prevent self-deletion
        if ($user->id === $request->user()->id) {
            return $this->error('You cannot delete your own account', 403);
        }

        // Log activity before deletion
        activity()
            ->performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['deleted_user' => $user->only('id', 'name', 'email')])
            ->log('User deleted');

        $this->userService->destroy($id);

        return $this->deleted('User deleted successfully');
    }

    /**
     * Deactivate a user.
     */
    public function deactivate(Request $request, string $id): JsonResponse
    {
        $this->authorize('update users');

        $user = $this->userService->getById($id);

        if (! $user) {
            return $this->notFound('User not found');
        }

        // Prevent deactivating self
        if ($user->id === $request->user()->id) {
            return $this->error('You cannot deactivate your own account', 403);
        }

        // Protect super-admin
        if ($user->hasRole('super-admin') && ! $request->user()->hasRole('super-admin')) {
            return $this->error('Only super-admin can deactivate a super-admin', 403);
        }

        $user = $this->userService->deactivate($id);

        activity()
            ->performedOn($user)
            ->causedBy($request->user())
            ->log('User deactivated');

        return $this->success(
            new UserResource($user),
            'User deactivated successfully'
        );
    }

    /**
     * Activate a user.
     */
    public function activate(Request $request, string $id): JsonResponse
    {
        $this->authorize('update users');

        $user = $this->userService->getById($id);

        if (! $user) {
            return $this->notFound('User not found');
        }

        $user = $this->userService->activate($id);

        activity()
            ->performedOn($user)
            ->causedBy($request->user())
            ->log('User activated');

        return $this->success(
            new UserResource($user),
            'User activated successfully'
        );
    }

    /**
     * Sync user roles.
     */
    public function syncRoles(SyncRolesRequest $request, string $id): JsonResponse
    {
        $user = $this->userService->getById($id);

        if (! $user) {
            return $this->notFound('User not found');
        }

        // Protect super-admin role assignment
        $roles = $request->input('roles');
        if (in_array('super-admin', $roles) && ! $request->user()->hasRole('super-admin')) {
            return $this->error('Only super-admin can assign super-admin role', 403);
        }

        // Prevent removing super-admin role from last super-admin
        if ($user->hasRole('super-admin') && ! in_array('super-admin', $roles)) {
            $superAdminCount = \App\Models\User::role('super-admin')->count();
            if ($superAdminCount <= 1) {
                return $this->error('Cannot remove the last super-admin role', 403);
            }
        }

        $user = $this->userService->syncRoles($id, $roles);

        activity()
            ->performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['roles' => $roles])
            ->log('User roles updated');

        return $this->success(
            new UserResource($user),
            'User roles updated successfully'
        );
    }

    /**
     * Get all user permissions (from roles + direct).
     */
    public function permissions(string $id): JsonResponse
    {
        $this->authorize('view users');

        try {
            $permissions = $this->userService->getPermissions($id);
            return $this->success($permissions, 'User permissions retrieved');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->notFound('User not found');
        }
    }

    /**
     * Sync user direct permissions.
     */
    public function syncPermissions(SyncPermissionsRequest $request, string $id): JsonResponse
    {
        try {
            $user = $this->userService->syncUserPermissions($id, $request->input('permissions'));

            activity()
                ->performedOn($user)
                ->causedBy($request->user())
                ->withProperties(['permissions' => $request->input('permissions')])
                ->log('User direct permissions synced');

            return $this->success([
                'direct_permissions' => $user->getDirectPermissions()->pluck('name'),
                'all_permissions' => $user->getAllPermissions()->pluck('name'),
            ], 'User permissions synced successfully');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->notFound('User not found');
        }
    }

    /**
     * Give a direct permission to user.
     */
    public function givePermission(GivePermissionRequest $request, string $id): JsonResponse
    {
        $permission = $request->input('permission');

        try {
            $user = $this->userService->givePermission($id, $permission);

            activity()
                ->performedOn($user)
                ->causedBy($request->user())
                ->withProperties(['permission' => $permission])
                ->log('Direct permission granted to user');

            return $this->success([
                'permission' => $permission,
                'direct_permissions' => $user->getDirectPermissions()->pluck('name'),
            ], 'Permission granted successfully');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->notFound('User not found');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * Revoke a direct permission from user.
     */
    public function revokePermission(RevokePermissionRequest $request, string $id): JsonResponse
    {
        $permission = $request->input('permission');

        try {
            $user = $this->userService->revokePermission($id, $permission);

            activity()
                ->performedOn($user)
                ->causedBy($request->user())
                ->withProperties(['permission' => $permission])
                ->log('Direct permission revoked from user');

            return $this->success([
                'permission' => $permission,
                'direct_permissions' => $user->getDirectPermissions()->pluck('name'),
            ], 'Permission revoked successfully');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->notFound('User not found');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
