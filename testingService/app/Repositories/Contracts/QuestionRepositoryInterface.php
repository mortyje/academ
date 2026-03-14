<?php

namespace App\Repositories\Contracts;

use App\Models\Question;

interface QuestionRepositoryInterface
{
    public function paginate(int $perPage = 15, array $filters = [], ?string $authorId = null);

    public function create(array $data): Question;

    public function find(string $id, ?string $authorId = null): ?Question;

    public function update(string $id, array $data): ?Question;

    public function delete(string $id): bool;
}
