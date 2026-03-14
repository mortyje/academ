<?php

namespace App\Repositories;

use App\Models\AttemptResultItem;
use App\Repositories\Contracts\AttemptResultRepositoryInterface;

class AttemptResultRepository implements AttemptResultRepositoryInterface
{
    public function replaceForAttempt(string $attemptId, array $rows): void
    {
        AttemptResultItem::query()->where('attempt_id', $attemptId)->delete();
        foreach ($rows as $row) {
            AttemptResultItem::create(array_merge($row, ['attempt_id' => $attemptId]));
        }
    }

    public function forAttempt(string $attemptId): array
    {
        return AttemptResultItem::query()->where('attempt_id', $attemptId)->get()->map(fn (AttemptResultItem $item) => $item->toArray())->all();
    }

    public function findByAttemptAndItem(string $attemptId, string $itemId): ?array
    {
        $resultItem = AttemptResultItem::query()->where('attempt_id', $attemptId)->where('item_id', $itemId)->first();

        return $resultItem?->toArray();
    }

    public function updateByAttemptAndItem(string $attemptId, string $itemId, array $data): void
    {
        AttemptResultItem::query()->where('attempt_id', $attemptId)->where('item_id', $itemId)->update($data);
    }
}
