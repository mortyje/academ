<?php
namespace App\Repositories\Contracts;
use App\Models\AttemptAnswer;
interface AnswerRepositoryInterface { public function upsertByAttempt(string $attemptId, array $answers): AttemptAnswer; public function findByAttempt(string $attemptId): ?AttemptAnswer; }
