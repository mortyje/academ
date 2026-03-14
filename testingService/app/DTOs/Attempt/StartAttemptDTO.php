<?php

namespace App\DTOs\Attempt;

readonly class StartAttemptDTO
{
    public function __construct(
        public string $userId,
        public ?string $lessonId,
        public ?string $groupId,
        public string $testId,
    ) {}

    public static function fromRequest(array $data, string $userId): self
    {
        return new self(
            userId: $userId,
            lessonId: $data['lesson_id'] ?? null,
            groupId: $data['group_id'] ?? null,
            testId: $data['test_id'],
        );
    }

    public function contextKey(): string
    {
        return sprintf('%s:%s', $this->userId, $this->lessonId ?? 'nolesson');
    }
}
