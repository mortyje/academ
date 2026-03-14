<?php

namespace App\Repositories\Contracts;

use App\Models\ReviewTask;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface ReviewTaskRepositoryInterface
{
    public function create(array $data): ReviewTask;

    public function find(string $id): ?ReviewTask;

    public function findForUpdate(string $id): ?ReviewTask;

    public function cursorPaginateQueue(
        ?string $groupId,
        ?string $status,
        int $perPage = 20,
        ?string $cursor = null,
        ?array $groupScopeIds = null,
    ): CursorPaginator;

    public function update(string $id, array $data): ?ReviewTask;

    public function pendingCountForAttempt(string $attemptId): int;
}
