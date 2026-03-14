<?php

namespace App\DTOs\Attempt;

readonly class PutAnswersDTO
{
    public function __construct(
        public string $attemptId,
        public array $answers,
    ) {}

    public static function fromRequest(string $attemptId, array $data): self
    {
        return new self(
            attemptId: $attemptId,
            answers: $data['answers'],
        );
    }
}
