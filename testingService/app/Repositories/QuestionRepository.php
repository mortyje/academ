<?php

namespace App\Repositories;

use App\Models\Question;
use App\Repositories\Contracts\QuestionRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class QuestionRepository implements QuestionRepositoryInterface
{
    public function paginate(int $perPage = 15, array $filters = [], ?string $authorId = null)
    {
        $query = Question::query()
            ->with([
                'currentDraftRevision:id,prompt,type,theme,tags,options,correct_indices,explanation,revision',
                'currentPublishedRevision:id,prompt,type,theme,tags,options,correct_indices,explanation,revision',
            ]);

        $this->applyAuthorScope($query, $authorId);
        $this->applyFilters($query, $filters);

        return $query->paginate($perPage);
    }

    public function create(array $data): Question
    {
        return Question::create($data);
    }

    public function find(string $id, ?string $authorId = null): ?Question
    {
        $query = Question::query()->whereKey($id);
        $this->applyAuthorScope($query, $authorId);

        return $query->first();
    }

    public function update(string $id, array $data): ?Question
    {
        $question = Question::find($id);
        if (!$question) {
            return null;
        }

        $question->update($data);
        $question->refresh();

        return $question;
    }

    public function delete(string $id): bool
    {
        $question = Question::find($id);
        if (!$question) {
            return false;
        }

        return (bool) $question->delete();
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
            $scope->whereHas('currentDraftRevision', function (Builder $draftQuery) use ($search, $theme, $tags): void {
                $this->applyRevisionFilters($draftQuery, $search, $theme, $tags);
            })->orWhere(function (Builder $fallbackScope) use ($search, $theme, $tags): void {
                $fallbackScope
                    ->whereNull('current_draft_revision_id')
                    ->whereHas('currentPublishedRevision', function (Builder $publishedQuery) use ($search, $theme, $tags): void {
                        $this->applyRevisionFilters($publishedQuery, $search, $theme, $tags);
                    });
            });
        });
    }

    private function applyRevisionFilters(Builder $query, ?string $search, ?string $theme, array $tags): void
    {
        if ($theme !== null) {
            $query->whereRaw('LOWER(theme) = ?', [mb_strtolower($theme)]);
        }

        if ($search !== null) {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(function (Builder $textQuery) use ($needle): void {
                $textQuery
                    ->whereRaw('LOWER(prompt) LIKE ?', [$needle])
                    ->orWhereRaw("LOWER(COALESCE(explanation, '')) LIKE ?", [$needle]);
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
