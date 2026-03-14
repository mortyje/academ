<?php

namespace App\Repositories;

use App\Models\TestVersion;
use App\Repositories\Contracts\TestVersionRepositoryInterface;

class TestVersionRepository implements TestVersionRepositoryInterface
{
    public function createDraft(string $testId, array $data): TestVersion
    {
        return TestVersion::create(array_merge($data, ['test_id' => $testId, 'kind' => 'draft']));
    }

    public function createPublished(string $testId, int $version, array $data): TestVersion
    {
        return TestVersion::create(array_merge($data, ['test_id' => $testId, 'kind' => 'published', 'version' => $version]));
    }

    public function find(string $id): ?TestVersion
    {
        return TestVersion::find($id);
    }

    public function findPublished(string $testId): ?TestVersion
    {
        return TestVersion::query()
            ->where('test_id', $testId)
            ->where('kind', 'published')
            ->orderByDesc('version')
            ->first();
    }

    public function findPublishedById(string $id): ?TestVersion
    {
        return TestVersion::query()
            ->whereKey($id)
            ->where('kind', 'published')
            ->first();
    }

    public function publishedIdsByTest(string $testId): array
    {
        return TestVersion::query()
            ->where('test_id', $testId)
            ->where('kind', 'published')
            ->pluck('id')
            ->all();
    }
}
