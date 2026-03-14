<?php

namespace App\Repositories\Contracts;

use App\Models\QuestionRevision;

interface QuestionRevisionRepositoryInterface
{
    public function createDraft(string $questionId, array $data): QuestionRevision;

    public function createPublished(string $questionId, int $revision, array $data): QuestionRevision;

    public function find(string $id): ?QuestionRevision;

    public function findPublished(string $questionId): ?QuestionRevision;

    public function findPublishedById(string $id): ?QuestionRevision;

    public function publishedIdsByQuestion(string $questionId): array;
}
