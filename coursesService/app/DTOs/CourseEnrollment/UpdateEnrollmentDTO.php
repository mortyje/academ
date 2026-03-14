<?php

namespace App\DTOs\CourseEnrollment;

readonly class UpdateEnrollmentDTO
{
    public function __construct(
        public ?string $status = null,
        public ?int $progress = null,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            status: $data['status'] ?? null,
            progress: $data['progress'] ?? null,
        );
    }

    public function toArray(): array
    {
        $data = [];

        if ($this->status !== null) {
            $data['status'] = $this->status;
        }

        if ($this->progress !== null) {
            $data['progress'] = $this->progress;
        }

        return $data;
    }
}
