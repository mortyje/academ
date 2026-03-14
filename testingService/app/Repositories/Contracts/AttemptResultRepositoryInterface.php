<?php
namespace App\Repositories\Contracts;
interface AttemptResultRepositoryInterface { public function replaceForAttempt(string $attemptId, array $rows): void; public function forAttempt(string $attemptId): array; public function findByAttemptAndItem(string $attemptId, string $itemId): ?array; public function updateByAttemptAndItem(string $attemptId, string $itemId, array $data): void; }
