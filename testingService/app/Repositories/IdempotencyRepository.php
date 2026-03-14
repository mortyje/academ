<?php

namespace App\Repositories;

use App\Models\IdempotencyKey;
use App\Repositories\Contracts\IdempotencyRepositoryInterface;

class IdempotencyRepository implements IdempotencyRepositoryInterface
{
    public function findByScopeAndKey(string $scope, string $key): ?IdempotencyKey
    {
        return IdempotencyKey::query()->where('scope', $scope)->where('idempotency_key', $key)->first();
    }

    public function findByScopeAndKeyForUpdate(string $scope, string $key): ?IdempotencyKey
    {
        return IdempotencyKey::query()->where('scope', $scope)->where('idempotency_key', $key)->lockForUpdate()->first();
    }

    public function create(array $data): IdempotencyKey
    {
        return IdempotencyKey::create($data);
    }
}
