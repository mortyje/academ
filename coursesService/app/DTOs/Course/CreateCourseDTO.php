<?php

namespace App\DTOs\Course;

readonly class CreateCourseDTO
{
    public function __construct(
        public string $subject,
        public string $examType,
        public string $title,
        public string $description,
        public int $durationWeeks,
        public ?array $groupIds = null,
        public ?array $modules = null,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            subject: $data['subject'],
            examType: $data['exam_type'],
            title: $data['title'],
            description: $data['description'],
            durationWeeks: $data['duration_weeks'],
            groupIds: $data['group_ids'] ?? null,
            modules: $data['modules'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'subject' => $this->subject,
            'exam_type' => $this->examType,
            'title' => $this->title,
            'description' => $this->description,
            'duration_weeks' => $this->durationWeeks,
            'group_ids' => $this->groupIds ?? [],
            'modules' => $this->modules ?? [],
        ];
    }
}
