<?php

namespace App\Repositories;

use App\Models\Attempt;
use App\Repositories\Contracts\AttemptRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;

class AttemptRepository implements AttemptRepositoryInterface
{
    public function create(array $data): Attempt
    {
        return Attempt::create($data);
    }

    public function find(string $id): ?Attempt
    {
        return Attempt::find($id);
    }

    public function findForUpdate(string $id): ?Attempt
    {
        return Attempt::query()->whereKey($id)->lockForUpdate()->first();
    }

    public function findInProgressByContext(string $contextKey): ?Attempt
    {
        return Attempt::query()->where('context_key', $contextKey)->where('status', 'in_progress')->first();
    }

    public function findInProgressByContextForUpdate(string $contextKey): ?Attempt
    {
        return Attempt::query()
            ->where('context_key', $contextKey)
            ->where('status', 'in_progress')
            ->lockForUpdate()
            ->first();
    }

    public function findLatestByContext(string $contextKey): ?Attempt
    {
        return Attempt::query()
            ->where('context_key', $contextKey)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();
    }

    public function findLatestByContextForUpdate(string $contextKey): ?Attempt
    {
        return Attempt::query()
            ->where('context_key', $contextKey)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();
    }

    public function cursorPaginateByFilters(array $filters, int $perPage = 20, ?string $cursor = null): CursorPaginator
    {
        $query = Attempt::query()->orderByDesc('submitted_at')->orderByDesc('id');

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (!empty($filters['group_id'])) {
            $query->where('group_id', $filters['group_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->cursorPaginate($perPage, ['*'], 'cursor', $cursor);
    }

    public function findExpiredInProgress(int $limit = 100): array
    {
        return Attempt::query()
            ->where('status', 'in_progress')
            ->where('expires_at', '<', now())
            ->orderBy('expires_at')
            ->limit($limit)
            ->get()
            ->all();
    }

    public function update(string $id, array $data): ?Attempt
    {
        $attempt = Attempt::find($id);
        if (!$attempt) {
            return null;
        }

        $attempt->update($data);
        $attempt->refresh();

        return $attempt;
    }
}
