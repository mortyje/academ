<?php

namespace App\Repositories;

use App\Models\AttemptAnswer;
use App\Repositories\Contracts\AnswerRepositoryInterface;

class AnswerRepository implements AnswerRepositoryInterface
{
    public function upsertByAttempt(string $attemptId, array $answers): AttemptAnswer
    {
        $record = AttemptAnswer::query()->where('attempt_id', $attemptId)->first();
        if (!$record) {
            return AttemptAnswer::create(['attempt_id' => $attemptId, 'answers' => $answers]);
        }

        $record->update(['answers' => $answers]);
        $record->refresh();

        return $record;
    }

    public function findByAttempt(string $attemptId): ?AttemptAnswer
    {
        return AttemptAnswer::query()->where('attempt_id', $attemptId)->first();
    }
}
