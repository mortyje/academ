<?php

namespace App\DTOs\Test;

readonly class UpdateTestDTO
{
    public function __construct(
        public string $testId,
        public ?string $title,
        public ?string $description,
        public ?int $timeLimitSec,
        public ?array $items,
        public ?array $settings,
        public ?array $tags,
    ) {}

    public static function fromRequest(string $testId, array $data): self
    {
        return new self(
            testId: $testId,
            title: $data['title'] ?? null,
            description: $data['description'] ?? null,
            timeLimitSec: $data['time_limit_sec'] ?? null,
            items: $data['items'] ?? null,
            settings: $data['settings'] ?? null,
            tags: array_key_exists('tags', $data) ? self::normalizeTags($data['tags']) : null,
        );
    }

    private static function normalizeTags(mixed $rawTags): array
    {
        if (!is_array($rawTags)) {
            return [];
        }

        $normalized = [];
        foreach ($rawTags as $tag) {
            if (!is_string($tag)) {
                continue;
            }

            $value = mb_strtolower(trim($tag));
            if ($value === '') {
                continue;
            }

            $normalized[] = $value;
        }

        return array_values(array_unique($normalized));
    }
}
