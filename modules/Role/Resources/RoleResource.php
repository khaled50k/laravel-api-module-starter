<?php

declare(strict_types=1);

namespace Modules\Role\Resources;

use Illuminate\Http\Request;
use Modules\Core\Abstracts\BaseResource;

class RoleResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'guard_name' => $this->guard_name,
            'permissions' => $this->whenLoaded('permissions', fn () => 
                PermissionResource::collection($this->permissions)
            ),
            'users_count' => $this->when(
                $this->relationLoaded('users'),
                fn () => $this->users->count()
            ),
            ...$this->getCommonAttributes(),
        ];
    }
}
