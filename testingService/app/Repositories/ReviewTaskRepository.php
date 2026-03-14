<?php

namespace App\Repositories;

use App\Models\ReviewTask;
use App\Repositories\Contracts\ReviewTaskRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;

class ReviewTaskRepository implements ReviewTaskRepositoryInterface
{
    public function create(array $data): ReviewTask
    {
        return ReviewTask::create($data);
    }

    public function find(string $id): ?ReviewTask
    {
        return ReviewTask::find($id);
    }

    public function findForUpdate(string $id): ?ReviewTask
    {
        return ReviewTask::query()->whereKey($id)->lockForUpdate()->first();
    }

    public function cursorPaginateQueue(
        ?string $groupId,
        ?string $status,
        int $perPage = 20,
        ?string $cursor = null,
        ?array $groupScopeIds = null,
    ): CursorPaginator
    {
        $query = ReviewTask::query()
            ->orderBy('created_at')
            ->orderBy('id');

        if (is_array($groupScopeIds)) {
            $normalizedGroupScopeIds = $this->normalizeGroupScopeIds($groupScopeIds);
            if ($normalizedGroupScopeIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('group_id', $normalizedGroupScopeIds);
            }
        }

        if (is_string($groupId) && $groupId !== '') {
            $query->where('group_id', $groupId);
        }

        if ($status === 'pending') {
            $query->where('status', 'new');
        }

        if ($status === 'claimed') {
            $query->where('status', 'claimed');
        }

        if ($status === 'graded') {
            $query->where('status', 'graded');
        }

        if ($status === 'active') {
            $query->whereIn('status', ['new', 'claimed']);
        }

        return $query->cursorPaginate($perPage, ['*'], 'cursor', $cursor);
    }

    private function normalizeGroupScopeIds(array $rawGroupScopeIds): array
    {
        $normalized = [];
        foreach ($rawGroupScopeIds as $groupId) {
            if (!is_string($groupId)) {
                continue;
            }

            $value = trim($groupId);
            if ($value === '') {
                continue;
            }

            $normalized[] = $value;
        }

        return array_values(array_unique($normalized));
    }

    public function update(string $id, array $data): ?ReviewTask
    {
        $task = ReviewTask::find($id);
        if (!$task) {
            return null;
        }

        $task->update($data);
        $task->refresh();

        return $task;
    }

    public function pendingCountForAttempt(string $attemptId): int
    {
        return ReviewTask::query()->where('attempt_id', $attemptId)->where('status', '!=', 'graded')->count();
    }
}
