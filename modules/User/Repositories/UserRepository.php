<?php

declare(strict_types=1);

namespace Modules\User\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Core\Abstracts\BaseRepository;

class UserRepository extends BaseRepository
{
    /**
     * Create a new repository instance.
     */
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    /**
     * Find user by email.
     */
    public function findByEmail(string $email): ?User
    {
        return $this->findFirstByField('email', $email);
    }

    /**
     * Get active users.
     */
    public function getActiveUsers(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->active()
            ->paginate($perPage);
    }

    /**
     * Get users by role.
     */
    public function getByRole(string $role, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->role($role)
            ->paginate($perPage);
    }

    /**
     * Search users by name or email.
     */
    public function search(string $query, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('email', 'like', "%{$query}%");
            })
            ->paginate($perPage);
    }

    /**
     * Get users with their roles.
     */
    public function getAllWithRoles(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->with('roles')
            ->paginate($perPage);
    }

    /**
     * Get recently registered users.
     */
    public function getRecentlyRegistered(int $days = 7, int $limit = 10): Collection
    {
        return $this->model->newQuery()
            ->where('created_at', '>=', now()->subDays($days))
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Deactivate a user.
     */
    public function deactivate(int|string $id): User
    {
        $user = $this->findOrFail($id);
        $user->update(['is_active' => false]);

        // Revoke all tokens
        $user->tokens()->delete();

        return $user->fresh();
    }

    /**
     * Activate a user.
     */
    public function activate(int|string $id): User
    {
        $user = $this->findOrFail($id);
        $user->update(['is_active' => true]);

        return $user->fresh();
    }
}
