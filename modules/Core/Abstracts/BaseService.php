<?php

declare(strict_types=1);

namespace Modules\Core\Abstracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Core\Contracts\RepositoryInterface;
use Modules\Core\Contracts\ServiceInterface;

abstract class BaseService implements ServiceInterface
{
    /**
     * The repository instance.
     */
    protected RepositoryInterface $repository;

    /**
     * Create a new service instance.
     */
    public function __construct(RepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Get all records with optional filters.
     */
    public function getAll(array $filters = []): Collection|LengthAwarePaginator
    {
        if (isset($filters['per_page'])) {
            return $this->repository->paginate((int) $filters['per_page']);
        }

        return $this->repository->all();
    }

    /**
     * Get a single record by ID.
     */
    public function getById(int|string $id): ?Model
    {
        return $this->repository->find($id);
    }

    /**
     * Create a new record.
     */
    public function store(array $data): Model
    {
        return $this->repository->create($data);
    }

    /**
     * Update an existing record.
     */
    public function update(int|string $id, array $data): Model
    {
        return $this->repository->update($id, $data);
    }

    /**
     * Delete a record.
     */
    public function destroy(int|string $id): bool
    {
        return $this->repository->delete($id);
    }

    /**
     * Get the underlying repository.
     */
    public function getRepository(): RepositoryInterface
    {
        return $this->repository;
    }
}
