<?php

namespace App\DTOs\Question;

readonly class UpdateQuestionDTO
{
    public function __construct(
        public string $questionId,
        public ?string $prompt,
        public ?string $theme,
        public ?array $tags,
        public ?array $options,
        public ?array $correctIndices,
        public ?string $explanation,
    ) {}

    public static function fromRequest(string $questionId, array $data): self
    {
        return new self(
            questionId: $questionId,
            prompt: $data['prompt'] ?? null,
            theme: array_key_exists('theme', $data) ? self::normalizeTheme($data['theme']) : null,
            tags: array_key_exists('tags', $data) ? self::normalizeTags($data['tags']) : null,
            options: $data['options'] ?? null,
            correctIndices: $data['correct_indices'] ?? null,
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
