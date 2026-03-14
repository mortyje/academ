<?php

namespace App\DTOs\Review;

readonly class ReleaseReviewTaskDTO
{
    public function __construct(
        public string $taskId,
        public string $teacherId,
    ) {}

    public static function fromRequest(string $taskId, string $teacherId): self
    {
        return new self($taskId, $teacherId);
    }
}
