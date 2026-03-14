<?php

namespace App\Services;

use App\DTOs\Question\QuestionVersionDTO;

readonly class SnapshotBuilderService
{
    public function __construct(private DefinitionCacheService $definitionCacheService) {}

    public function buildForTestVersion(string $testVersionId): array
    {
        $testVersion = $this->definitionCacheService->getTestVersion($testVersionId);

        return $this->hydrate($testVersion->items, $testVersionId);
    }

    public function hydrate(array $rawItems, ?string $testVersionId = null): array
    {
        $normalized = [];
        $usedItemIds = [];
        $questionById = [];
        $questionByVersionId = [];

        foreach (array_values($rawItems) as $index => $rawItem) {
            if (!is_array($rawItem)) {
                continue;
            }

            $questionId = $this->stringOrNull($rawItem['question_id'] ?? null);
            $questionVersionId = $this->stringOrNull(
                $rawItem['question_revision_id'] ?? $rawItem['question_version_id'] ?? null,
            );
            $questionVersion = $this->resolveQuestionVersion(
                $rawItem,
                $questionId,
                $questionVersionId,
                $questionById,
                $questionByVersionId,
            );

            $itemId = $this->resolveItemId($rawItem, $questionId, $index, $usedItemIds);
            $options = $this->normalizeOptions($rawItem['options'] ?? null, $questionVersion, $itemId);
            $type = $this->resolveType($rawItem, $questionVersion);
            $correctOptionIds = $this->resolveCorrectOptionIds($rawItem, $questionVersion, $options, $type);
            $prompt = $this->resolvePrompt($rawItem, $questionVersion);

            $normalized[] = [
                'item_id' => $itemId,
                'question_id' => $questionId ?? $questionVersion?->questionId,
                'question_revision_id' => $questionVersionId ?? $questionVersion?->id,
                'test_version_id' => $testVersionId,
                'order' => $this->resolveOrder($rawItem, $index),
                'prompt' => $prompt,
                'type' => $type,
                'options' => $options,
                'correct_option_ids' => $correctOptionIds,
                'weight' => $this->resolveWeight($rawItem),
            ];
        }

        usort($normalized, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        return $normalized;
    }

    private function resolveQuestionVersion(
        array $rawItem,
        ?string $questionId,
        ?string $questionVersionId,
        array &$questionById,
        array &$questionByVersionId,
    ): ?QuestionVersionDTO {
        $embeddedDefinition = $this->hasEmbeddedQuestionDefinition($rawItem);
        $type = $this->stringOrNull($rawItem['type'] ?? null);
        $requiresCorrectIds = ($type !== 'essay') && !$this->hasExplicitCorrectOptionIds($rawItem);

        if ($embeddedDefinition && !$requiresCorrectIds) {
            return null;
        }

        if ($questionVersionId) {
            if (!isset($questionByVersionId[$questionVersionId])) {
                $questionByVersionId[$questionVersionId] = $this->definitionCacheService
                    ->getQuestionVersion($questionVersionId);
            }

            return $questionByVersionId[$questionVersionId];
        }

        if (!$questionId) {
            return null;
        }

        if (!isset($questionById[$questionId])) {
            $questionById[$questionId] = $this->definitionCacheService
                ->getPublishedQuestionVersion($questionId);
        }

        return $questionById[$questionId];
    }

    private function hasEmbeddedQuestionDefinition(array $rawItem): bool
    {
        return is_string($rawItem['prompt'] ?? null)
            && is_string($rawItem['type'] ?? null)
            && is_array($rawItem['options'] ?? null);
    }

    private function hasExplicitCorrectOptionIds(array $rawItem): bool
    {
        return is_array($rawItem['correct_option_ids'] ?? null)
            && count($rawItem['correct_option_ids']) > 0;
    }

    private function resolveItemId(array $rawItem, ?string $questionId, int $index, array &$usedItemIds): string
    {
        $candidate = $this->stringOrNull($rawItem['item_id'] ?? null);
        if (!$candidate) {
            $candidate = $questionId ?: "item-".($index + 1);
        }

        if (!isset($usedItemIds[$candidate])) {
            $usedItemIds[$candidate] = 1;

            return $candidate;
        }

        $usedItemIds[$candidate]++;

        return sprintf('%s-%d', $candidate, $usedItemIds[$candidate]);
    }

    private function normalizeOptions($rawOptions, ?QuestionVersionDTO $questionVersion, string $itemId): array
    {
        $source = is_array($rawOptions) ? $rawOptions : ($questionVersion?->options ?? []);
        $normalized = [];

        foreach (array_values($source) as $index => $rawOption) {
            if (!is_array($rawOption)) {
                continue;
            }

            $optionId = $this->stringOrNull($rawOption['option_id'] ?? null)
                ?? $this->stringOrNull($rawOption['id'] ?? null)
                ?? sprintf('%s-opt-%d', $itemId, $index + 1);

            $text = $this->stringOrNull($rawOption['text'] ?? null) ?? '';
            $order = $this->intOrNull($rawOption['order'] ?? null) ?? $index;

            $normalized[] = [
                'option_id' => $optionId,
                'id' => $optionId,
                'text' => $text,
                'order' => $order,
            ];
        }

        usort($normalized, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        return array_values($normalized);
    }

    private function resolveCorrectOptionIds(
        array $rawItem,
        ?QuestionVersionDTO $questionVersion,
        array $options,
        string $type,
    ): array {
        if ($type === 'essay') {
            return [];
        }

        $explicit = $rawItem['correct_option_ids'] ?? null;
        if (is_array($explicit) && count($explicit) > 0) {
            return array_values(array_map(static fn ($value) => (string) $value, $explicit));
        }

        if (!$questionVersion) {
            return [];
        }

        $optionIdsByIndex = [];
        foreach (array_values($options) as $index => $option) {
            $optionIdsByIndex[$index] = (string) ($option['option_id'] ?? $option['id']);
        }

        $resolved = [];
        foreach ($questionVersion->correctIndices as $optionIndex) {
            $numericIndex = (int) $optionIndex;
            if (array_key_exists($numericIndex, $optionIdsByIndex)) {
                $resolved[] = $optionIdsByIndex[$numericIndex];
            }
        }

        return $resolved;
    }

    private function resolveType(array $rawItem, ?QuestionVersionDTO $questionVersion): string
    {
        $rawType = $this->stringOrNull($rawItem['type'] ?? null);
        if ($rawType) {
            return $rawType;
        }

        return $questionVersion?->type ?? 'single_choice';
    }

    private function resolvePrompt(array $rawItem, ?QuestionVersionDTO $questionVersion): string
    {
        $rawPrompt = $this->stringOrNull($rawItem['prompt'] ?? null);
        if ($rawPrompt !== null) {
            return $rawPrompt;
        }

        return $questionVersion?->prompt ?? '';
    }

    private function resolveOrder(array $rawItem, int $index): int
    {
        return $this->intOrNull($rawItem['order'] ?? null) ?? $index;
    }

    private function resolveWeight(array $rawItem): float
    {
        $weight = $rawItem['weight'] ?? 0;
        if (!is_numeric($weight)) {
            return 0.0;
        }

        return (float) $weight;
    }

    private function stringOrNull($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function intOrNull($value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_numeric($value) && (string) (int) $value === (string) $value) {
            return (int) $value;
        }

        return null;
    }
}
