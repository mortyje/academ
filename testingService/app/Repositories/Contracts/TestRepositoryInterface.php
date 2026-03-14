<?php

namespace App\Repositories\Contracts;

use App\Models\TestModel;

interface TestRepositoryInterface
{
    public function paginate(int $perPage = 15, array $filters = [], ?string $authorId = null);

    public function create(array $data): TestModel;

    public function find(string $id, ?string $authorId = null): ?TestModel;

    public function update(string $id, array $data): ?TestModel;

    public function delete(string $id): bool;

    public function existsPublishedUsingQuestion(string $questionId): bool;
}
