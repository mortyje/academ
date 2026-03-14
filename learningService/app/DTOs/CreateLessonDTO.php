<?php

namespace App\DTOs;

class CreateLessonDTO
{
    public function __construct(
        public string $title,
        public string $type,
        public ?string $videoKey = null,
        public ?string $content = null,
        public ?string $testId = null,
    ){}

    public static function fromArray(array $data): self
    {
        return new self(
            title: $data['title'],
            type: $data['type'],
            videoKey: $data['video_key'] ?? null,
            content: $data['content'] ?? null,
            testId: $data['test_id'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'type' => $this->type,
            'video_key' => $this->videoKey ?? null,
            'content' => $this->content ?? null,
            'test_id' => $this->testId ?? null,
        ];
    }
}
