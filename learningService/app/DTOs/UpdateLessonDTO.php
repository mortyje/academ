<?php

namespace App\DTOs;

class UpdateLessonDTO
{
    public function __construct(
        public ?string $title = null,
        public ?string $type = null,
        public ?string $videoKey = null,
        public ?string $content = null,
        public ?string $testId = null,
    ){}

    public static function fromArray(array $data): self
    {
        return new self(
            title: $data['title'] ?? null,
            type: $data['type'] ?? null,
            videoKey: $data['video_key'] ?? null,
            content: $data['content'] ?? null,
            testId: $data['test_id'] ?? null,
        );
    }

    public function toArray(): array
    {
        $data = [];

        if ($this->title !== null) {
            $data['title'] = $this->title;
        }
        if ($this->type !== null) {
            $data['type'] = $this->type;
        }
        if ($this->videoKey !== null) {
            $data['video_key'] = $this->videoKey;
        }
        if ($this->content !== null) {
            $data['content'] = $this->content;
        }
        if ($this->testId !== null) {
            $data['test_id'] = $this->testId;
        }

        return $data;
    }
}
