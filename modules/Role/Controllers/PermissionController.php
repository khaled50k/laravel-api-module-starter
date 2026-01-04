<?php

declare(strict_types=1);

namespace Modules\Role\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\Abstracts\BaseController;
use Modules\Role\Requests\CreatePermissionRequest;
use Modules\Role\Resources\PermissionResource;
use Modules\Role\Services\RoleService;
use Spatie\Permission\Models\Permission;

class PermissionController extends BaseController
{
    public function __construct(
        protected RoleService $roleService
    ) {}

    /**
     * Get all permissions.
     */
    public function index(): JsonResponse
    {
        $this->authorize('view permissions');

        $permissions = Permission::all();

        return $this->success(
            PermissionResource::collection($permissions),
            'Permissions retrieved successfully'
        );
    }

    /**
     * Get permissions grouped by module.
     */
    public function grouped(): JsonResponse
    {
        $this->authorize('view permissions');

        $permissions = Permission::all()->groupBy(function ($permission) {
            // Extract module from permission name (e.g., "view users" -> "users")
            $parts = explode(' ', $permission->name);
            return count($parts) > 1 ? $parts[1] : 'general';
        });

        return $this->success(
            $permissions->map(fn ($group) => PermissionResource::collection($group)),
            'Permissions grouped by module'
        );
    }

    /**
     * Create a new permission.
     */
    public function store(CreatePermissionRequest $request): JsonResponse
    {
        $permission = Permission::create([
            'name' => $request->input('name'),
            'guard_name' => $request->input('guard_name', 'web'),
        ]);

        activity()
            ->performedOn($permission)
            ->causedBy($request->user())
            ->log('Permission created');

        return $this->created(
            new PermissionResource($permission),
            'Permission created successfully'
        );
    }

    /**
     * Delete a permission.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->authorize('delete permissions');

        $permission = Permission::find($id);

        if (! $permission) {
            return $this->notFound('Permission not found');
        }

        activity()
            ->causedBy($request->user())
            ->withProperties(['deleted_permission' => $permission->name])
            ->log('Permission deleted');

        $permission->delete();

        return $this->deleted('Permission deleted successfully');
    }
}
