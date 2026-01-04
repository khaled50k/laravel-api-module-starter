<?php

declare(strict_types=1);

namespace Modules\Role\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\Abstracts\BaseController;
use Modules\Role\Requests\CreateRoleRequest;
use Modules\Role\Requests\SyncRolePermissionsRequest;
use Modules\Role\Requests\UpdateRoleRequest;
use Modules\Role\Resources\RoleResource;
use Modules\Role\Services\RoleService;

class RoleController extends BaseController
{
    public function __construct(
        protected RoleService $roleService
    ) {}

    /**
     * Get all roles.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('view roles');

        $roles = $this->roleService->getAll($request->all());

        return $this->success(
            RoleResource::collection($roles),
            'Roles retrieved successfully'
        );
    }

    /**
     * Get a specific role.
     */
    public function show(string $id): JsonResponse
    {
        $this->authorize('view roles');

        $role = $this->roleService->getById($id);

        if (! $role) {
            return $this->notFound('Role not found');
        }

        $role->load('permissions');

        return $this->success(
            new RoleResource($role),
            'Role retrieved successfully'
        );
    }

    /**
     * Create a new role.
     */
    public function store(CreateRoleRequest $request): JsonResponse
    {
        $role = $this->roleService->create($request->validated());

        activity()
            ->performedOn($role)
            ->causedBy($request->user())
            ->withProperties(['permissions' => $request->input('permissions', [])])
            ->log('Role created');

        return $this->created(
            new RoleResource($role),
            'Role created successfully'
        );
    }

    /**
     * Update a role.
     */
    public function update(UpdateRoleRequest $request, string $id): JsonResponse
    {
        $role = $this->roleService->getById($id);

        if (! $role) {
            return $this->notFound('Role not found');
        }

        // Prevent updating protected roles
        if (in_array($role->name, ['super-admin', 'admin'])) {
            return $this->error('Cannot modify protected roles', 403);
        }

        $role = $this->roleService->update($id, $request->validated());

        activity()
            ->performedOn($role)
            ->causedBy($request->user())
            ->log('Role updated');

        return $this->success(
            new RoleResource($role),
            'Role updated successfully'
        );
    }

    /**
     * Delete a role.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->authorize('delete roles');

        $role = $this->roleService->getById($id);

        if (! $role) {
            return $this->notFound('Role not found');
        }

        // Prevent deleting protected roles
        if (in_array($role->name, ['super-admin', 'admin', 'user'])) {
            return $this->error('Cannot delete protected roles', 403);
        }

        activity()
            ->causedBy($request->user())
            ->withProperties(['deleted_role' => $role->name])
            ->log('Role deleted');

        $this->roleService->destroy($id);

        return $this->deleted('Role deleted successfully');
    }

    /**
     * Sync role permissions.
     */
    public function syncPermissions(SyncRolePermissionsRequest $request, string $id): JsonResponse
    {
        $role = $this->roleService->getById($id);

        if (! $role) {
            return $this->notFound('Role not found');
        }

        $role = $this->roleService->syncPermissions($id, $request->input('permissions'));

        activity()
            ->performedOn($role)
            ->causedBy($request->user())
            ->withProperties(['permissions' => $request->input('permissions')])
            ->log('Role permissions updated');

        return $this->success(
            new RoleResource($role),
            'Role permissions updated successfully'
        );
    }
}
