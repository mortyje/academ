<?php

namespace App\DTOs\Review;

readonly class GradeReviewTaskDTO
{
    public function __construct(
        public string $taskId,
        public float $scoreAwarded,
        public ?string $comment,
    ) {}

    public static function fromRequest(string $taskId, array $data): self
    {
        return new self(
            $taskId,
            (float) $data['score_awarded'],
            array_key_exists('comment', $data) ? $data['comment'] : null,
        );
    }
}
