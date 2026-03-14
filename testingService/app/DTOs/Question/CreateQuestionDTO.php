<?php

namespace App\DTOs\Question;

readonly class CreateQuestionDTO
{
    public function __construct(
        public string $prompt,
        public string $type,
        public string $theme,
        public array $tags,
        public array $options,
        public array $correctIndices,
        public ?string $explanation,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            prompt: $data['prompt'],
            type: $data['type'],
            theme: self::normalizeTheme($data['theme'] ?? null),
            tags: self::normalizeTags($data['tags'] ?? []),
            options: $data['options'] ?? [],
            correctIndices: $data['correct_indices'] ?? [],
            explanation: $data['explanation'] ?? null,
        );
    }

    private static function normalizeTheme($theme): string
    {
        if (!is_string($theme)) {
            return 'general';
        }

        $normalized = mb_strtolower(trim($theme));

        return $normalized !== '' ? $normalized : 'general';
    }

    private static function normalizeTags($rawTags): array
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
