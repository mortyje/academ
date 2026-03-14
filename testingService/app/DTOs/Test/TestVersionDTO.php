<?php

namespace App\DTOs\Test;

readonly class TestVersionDTO
{
    public function __construct(
        public string $id,
        public string $testId,
        public int $version,
        public string $title,
        public ?string $description,
        public ?int $timeLimitSec,
        public array $items,
        public array $settings,
        public array $themes,
        public array $tags,
        public float $maxScore,
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'test_id' => $this->testId,
            'version' => $this->version,
            'title' => $this->title,
            'description' => $this->description,
            'time_limit_sec' => $this->timeLimitSec,
            'items' => $this->items,
            'settings' => $this->settings,
            'themes' => $this->themes,
            'tags' => $this->tags,
            'max_score' => $this->maxScore,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            testId: $data['test_id'],
            version: (int) $data['version'],
            title: $data['title'],
            description: $data['description'] ?? null,
            timeLimitSec: isset($data['time_limit_sec']) ? (int) $data['time_limit_sec'] : null,
            items: $data['items'] ?? [],
            settings: $data['settings'] ?? [],
            themes: is_array($data['themes'] ?? null) ? array_values($data['themes']) : [],
            tags: is_array($data['tags'] ?? null) ? array_values($data['tags']) : [],
            maxScore: (float) ($data['max_score'] ?? 0),
        );
    }
}
