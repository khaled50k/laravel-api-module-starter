<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface ServiceInterface
{
    /**
     * Get all records with optional filters.
     */
    public function getAll(array $filters = []): Collection|LengthAwarePaginator;

    /**
     * Get a single record by ID.
     */
    public function getById(int|string $id): ?Model;

    /**
     * Create a new record.
     */
    public function store(array $data): Model;

    /**
     * Update an existing record.
     */
    public function update(int|string $id, array $data): Model;

    /**
     * Delete a record.
     */
    public function destroy(int|string $id): bool;
}
