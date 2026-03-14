<?php

namespace App\DTOs\Question;

readonly class QuestionVersionDTO
{
    public function __construct(
        public string $id,
        public string $questionId,
        public int $version,
        public string $prompt,
        public string $type,
        public string $theme,
        public array $tags,
        public array $options,
        public array $correctIndices,
        public ?string $explanation,
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'question_id' => $this->questionId,
            'version' => $this->version,
            'prompt' => $this->prompt,
            'type' => $this->type,
            'theme' => $this->theme,
            'tags' => $this->tags,
            'options' => $this->options,
            'correct_indices' => $this->correctIndices,
            'explanation' => $this->explanation,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            questionId: $data['question_id'],
            version: (int) $data['version'],
            prompt: $data['prompt'],
            type: $data['type'],
            theme: is_string($data['theme'] ?? null) ? (string) $data['theme'] : 'general',
            tags: is_array($data['tags'] ?? null) ? array_values($data['tags']) : [],
            options: $data['options'] ?? [],
            correctIndices: $data['correct_indices'] ?? [],
            explanation: $data['explanation'] ?? null,
        );
    }
}
