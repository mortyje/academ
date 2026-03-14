<?php

namespace App\Repositories\Contracts;

use App\Models\TestVersion;

interface TestVersionRepositoryInterface
{
    public function createDraft(string $testId, array $data): TestVersion;

    public function createPublished(string $testId, int $version, array $data): TestVersion;

    public function find(string $id): ?TestVersion;

    public function findPublished(string $testId): ?TestVersion;

    public function findPublishedById(string $id): ?TestVersion;

    public function publishedIdsByTest(string $testId): array;
}
