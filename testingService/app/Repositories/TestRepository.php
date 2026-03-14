<?php

namespace App\Repositories;

use App\Models\TestModel;
use App\Repositories\Contracts\TestRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class TestRepository implements TestRepositoryInterface
{
    public function paginate(int $perPage = 15, array $filters = [], ?string $authorId = null)
    {
        $query = TestModel::query()
            ->with([
                'currentDraftVersion:id,title,description,time_limit_sec,items,settings,themes,tags,max_score,version',
                'currentPublishedVersion:id,title,description,time_limit_sec,items,settings,themes,tags,max_score,version',
            ]);

        $this->applyAuthorScope($query, $authorId);
        $this->applyFilters($query, $filters);

        return $query->paginate($perPage);
    }

    public function create(array $data): TestModel
    {
        return TestModel::create($data);
    }

    public function find(string $id, ?string $authorId = null): ?TestModel
    {
        $query = TestModel::query()->whereKey($id);
        $this->applyAuthorScope($query, $authorId);

        return $query->first();
    }

    public function update(string $id, array $data): ?TestModel
    {
        $test = TestModel::find($id);
        if (!$test) {
            return null;
        }

        $test->update($data);
        $test->refresh();

        return $test;
    }

    public function delete(string $id): bool
    {
        $test = TestModel::find($id);
        if (!$test) {
            return false;
        }

        return (bool) $test->delete();
    }

    public function existsPublishedUsingQuestion(string $questionId): bool
    {
        return TestModel::query()
            ->where('status', 'published')
            ->whereNotNull('current_published_version_id')
            ->whereHas('currentPublishedVersion', function (Builder $query) use ($questionId): void {
                $query->whereRaw(
                    "EXISTS (SELECT 1 FROM jsonb_array_elements(items) AS item WHERE item->>'question_id' = ?)",
                    [$questionId],
                );
            })
            ->exists();
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        $search = $this->normalizeNullableString($filters['search'] ?? null);
        $theme = $this->normalizeNullableString($filters['theme'] ?? null);
        $tags = $this->normalizeTags($filters['tags'] ?? []);

        if ($search === null && $theme === null && $tags === []) {
            return;
        }

        $query->where(function (Builder $scope) use ($search, $theme, $tags): void {
            $scope->whereHas('currentDraftVersion', function (Builder $draftQuery) use ($search, $theme, $tags): void {
                $this->applyVersionFilters($draftQuery, $search, $theme, $tags);
            })->orWhere(function (Builder $fallbackScope) use ($search, $theme, $tags): void {
                $fallbackScope
                    ->whereNull('current_draft_version_id')
                    ->whereHas('currentPublishedVersion', function (Builder $publishedQuery) use ($search, $theme, $tags): void {
                        $this->applyVersionFilters($publishedQuery, $search, $theme, $tags);
                    });
            });
        });
    }

    private function applyVersionFilters(Builder $query, ?string $search, ?string $theme, array $tags): void
    {
        if ($theme !== null) {
            $query->whereJsonContains('themes', mb_strtolower($theme));
        }

        if ($search !== null) {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(function (Builder $textQuery) use ($needle): void {
                $textQuery
                    ->whereRaw('LOWER(title) LIKE ?', [$needle])
                    ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$needle]);
            });
        }

        if ($tags !== []) {
            $query->where(function (Builder $tagQuery) use ($tags): void {
                foreach ($tags as $tag) {
                    $tagQuery->orWhereJsonContains('tags', $tag);
                }
            });
        }
    }

    private function normalizeNullableString($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $normalized = trim($value);

        return $normalized !== '' ? $normalized : null;
    }

    private function normalizeTags($rawTags): array
    {
        if (!is_array($rawTags)) {
            return [];
        }

        $normalized = [];
        foreach ($rawTags as $tag) {
            if (!is_string($tag)) {
                continue;
            }

            $value = mb_strtolower(trim($tag));
            if ($value === '') {
                continue;
            }

            $normalized[] = $value;
        }

        return array_values(array_unique($normalized));
    }

    private function applyAuthorScope(Builder $query, ?string $authorId): void
    {
        $normalizedAuthorId = $this->normalizeNullableString($authorId);
        if ($normalizedAuthorId === null) {
            return;
        }

        $query->where('author_id', $normalizedAuthorId);
    }
}
