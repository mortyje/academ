<?php

namespace App\DTOs\Course;

readonly class UpdateCourseDTO
{
    public function __construct(
        public ?string $subject = null,
        public ?string $examType = null,
        public ?string $title = null,
        public ?string $description = null,
        public ?int $durationWeeks = null,
        public ?array $groupIds = null,
        public ?array $modules = null,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            subject: $data['subject'] ?? null,
            examType: $data['exam_type'] ?? null,
            title: $data['title'] ?? null,
            description: $data['description'] ?? null,
            durationWeeks: $data['duration_weeks'] ?? null,
            groupIds: $data['group_ids'] ?? null,
            modules: $data['modules'] ?? null,
        );
    }

    public function toArray(): array
    {
        $data = [];

        if ($this->subject !== null) {
            $data['subject'] = $this->subject;
        }

        if ($this->examType !== null) {
            $data['exam_type'] = $this->examType;
        }

        if ($this->title !== null) {
            $data['title'] = $this->title;
        }

        if ($this->description !== null) {
            $data['description'] = $this->description;
        }

        if ($this->durationWeeks !== null) {
            $data['duration_weeks'] = $this->durationWeeks;
        }

        if ($this->groupIds !== null) {
            $data['group_ids'] = $this->groupIds;
        }

        if ($this->modules !== null) {
            $data['modules'] = $this->modules;
        }

        return $data;
    }
}
