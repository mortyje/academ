<?php

namespace App\DTOs\Test;

readonly class CreateTestDTO
{
    public function __construct(
        public string $title,
        public ?string $description,
        public ?int $timeLimitSec,
        public array $items,
        public array $settings,
        public array $tags,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            title: $data['title'],
            description: $data['description'] ?? null,
            timeLimitSec: $data['time_limit_sec'] ?? null,
            items: $data['items'],
            settings: $data['settings'],
            tags: self::normalizeTags($data['tags'] ?? []),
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
