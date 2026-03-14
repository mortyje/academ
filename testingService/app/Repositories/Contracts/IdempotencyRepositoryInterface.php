<?php

namespace App\Repositories\Contracts;

use App\Models\IdempotencyKey;

interface IdempotencyRepositoryInterface
{
    public function findByScopeAndKey(string $scope, string $key): ?IdempotencyKey;

    public function findByScopeAndKeyForUpdate(string $scope, string $key): ?IdempotencyKey;

    public function create(array $data): IdempotencyKey;
}
