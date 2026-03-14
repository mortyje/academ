<?php

namespace App\Repositories;

use App\Models\QuestionRevision;
use App\Repositories\Contracts\QuestionRevisionRepositoryInterface;

class QuestionRevisionRepository implements QuestionRevisionRepositoryInterface
{
    public function createDraft(string $questionId, array $data): QuestionRevision
    {
        return QuestionRevision::create(array_merge($data, ['question_id' => $questionId, 'kind' => 'draft']));
    }

    public function createPublished(string $questionId, int $revision, array $data): QuestionRevision
    {
        return QuestionRevision::create(array_merge($data, ['question_id' => $questionId, 'kind' => 'published', 'revision' => $revision]));
    }

    public function find(string $id): ?QuestionRevision
    {
        return QuestionRevision::find($id);
    }

    public function findPublished(string $questionId): ?QuestionRevision
    {
        return QuestionRevision::query()
            ->where('question_id', $questionId)
            ->where('kind', 'published')
            ->orderByDesc('revision')
            ->first();
    }

    public function findPublishedById(string $id): ?QuestionRevision
    {
        return QuestionRevision::query()
            ->whereKey($id)
            ->where('kind', 'published')
            ->first();
    }

    public function publishedIdsByQuestion(string $questionId): array
    {
        return QuestionRevision::query()
            ->where('question_id', $questionId)
            ->where('kind', 'published')
            ->pluck('id')
            ->all();
    }
}
