<?php

namespace App\Repositories\Contracts;

use App\Models\Attempt;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface AttemptRepositoryInterface
{
    public function create(array $data): Attempt;

    public function find(string $id): ?Attempt;

    public function findForUpdate(string $id): ?Attempt;

    public function findInProgressByContext(string $contextKey): ?Attempt;

    public function findInProgressByContextForUpdate(string $contextKey): ?Attempt;

    public function findLatestByContext(string $contextKey): ?Attempt;

    public function findLatestByContextForUpdate(string $contextKey): ?Attempt;

    public function cursorPaginateByFilters(array $filters, int $perPage = 20, ?string $cursor = null): CursorPaginator;

    public function findExpiredInProgress(int $limit = 100): array;

    public function update(string $id, array $data): ?Attempt;
}
