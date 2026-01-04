<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface RepositoryInterface
{
    /**
     * Get all records.
     */
    public function all(array $columns = ['*']): Collection;

    /**
     * Find a record by ID.
     */
    public function find(int|string $id, array $columns = ['*']): ?Model;

    /**
     * Find a record by ID or fail.
     */
    public function findOrFail(int|string $id, array $columns = ['*']): Model;

    /**
     * Create a new record.
     */
    public function create(array $data): Model;

    /**
     * Update a record by ID.
     */
    public function update(int|string $id, array $data): Model;

    /**
     * Delete a record by ID.
     */
    public function delete(int|string $id): bool;

    /**
     * Paginate records.
     */
    public function paginate(int $perPage = 15, array $columns = ['*']): LengthAwarePaginator;

    /**
     * Find records by a specific field.
     */
    public function findByField(string $field, mixed $value, array $columns = ['*']): Collection;

    /**
     * Find first record by a specific field.
     */
    public function findFirstByField(string $field, mixed $value, array $columns = ['*']): ?Model;
}
